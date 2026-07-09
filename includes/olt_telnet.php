<?php
/**
 * Pure PHP Telnet Client
 * Uses raw TCP sockets for OLT CLI communication
 * Supports auto-login, command execution, and prompt detection
 */

class PhpTelnetClient
{
    private $socket = null;
    private $host;
    private $port;
    private $timeout;
    private $prompt = '#';
    private $buffer = '';
    private $debug = false;
    private $debugLog = [];

    const IAC  = "\xFF"; // Interpret As Command
    const DONT = "\xFE";
    const DO   = "\xFD";
    const WONT = "\xFC";
    const WILL = "\xFB";
    const SB   = "\xFA"; // Subnegotiation Begin
    const SE   = "\xF0"; // Subnegotiation End

    // Common Telnet options
    const OPT_ECHO      = "\x01";
    const OPT_SGA       = "\x03"; // Suppress Go Ahead
    const OPT_TTYPE     = "\x18"; // Terminal Type
    const OPT_NAWS      = "\x1F"; // Window Size
    const OPT_LINEMODE  = "\x22";

    public function __construct($timeout = 10, $debug = false)
    {
        $this->timeout = $timeout;
        $this->debug = $debug;
    }

    /**
     * Connect to OLT via Telnet and auto-login
     */
    public function connect($host, $port, $username, $password, $brand = 'generic')
    {
        $this->host = $host;
        $this->port = $port;
        $this->debugLog = [];

        $errno = 0;
        $errstr = '';
        $this->socket = @stream_socket_client(
            "tcp://{$host}:{$port}",
            $errno,
            $errstr,
            $this->timeout
        );

        if ($this->socket === false) {
            throw new Exception("Telnet connection failed to {$host}:{$port}: {$errstr} (errno: {$errno})");
        }

        stream_set_timeout($this->socket, $this->timeout);
        stream_set_blocking($this->socket, true);

        // Read initial banner and negotiate Telnet options
        $this->negotiateAndRead(3);

        // Auto-login based on brand
        return $this->autoLogin($username, $password, $brand);
    }

    /**
     * Auto-login handling for different OLT brands
     */
    private function autoLogin($username, $password, $brand)
    {
        // Wait for login/username prompt
        $output = $this->readUntilMatch(['ogin:', 'sername:', 'User:', 'user:'], 10);
        $this->log("LOGIN_PROMPT", $output);

        // Send username
        $this->write($username . "\r\n");
        usleep(500000); // 500ms wait

        // Wait for password prompt
        $output = $this->readUntilMatch(['assword:', 'ass:'], 10);
        $this->log("PASSWORD_PROMPT", $output);

        // Send password
        $this->write($password . "\r\n");
        usleep(1000000); // 1s wait

        // Wait for command prompt
        $prompts = $this->getBrandPrompts($brand);
        $output = $this->readUntilMatch($prompts, 10);
        $this->log("AFTER_LOGIN", $output);

        // Check if login failed
        $lowerOutput = strtolower($output);
        if (strpos($lowerOutput, 'fail') !== false ||
            strpos($lowerOutput, 'invalid') !== false ||
            strpos($lowerOutput, 'denied') !== false ||
            strpos($lowerOutput, 'incorrect') !== false) {
            throw new Exception("Login failed: Authentication error");
        }

        // Detect the actual prompt
        $lines = explode("\n", trim($output));
        $lastLine = trim(end($lines));
        if (!empty($lastLine)) {
            // Extract the prompt (last non-empty line)
            if (preg_match('/[#>]\s*$/', $lastLine)) {
                $this->prompt = $lastLine;
            }
        }

        return true;
    }

    /**
     * Send a single command and return output
     */
    public function sendCommand($command, $waitTime = 3, $customPrompts = null)
    {
        if (!$this->socket) {
            throw new Exception("Not connected");
        }

        $this->write($command . "\r\n");
        usleep(300000); // 300ms delay

        $prompts = $customPrompts ?? $this->getDefaultPrompts();
        $output = $this->readUntilMatch($prompts, $waitTime);
        $this->log("CMD: {$command}", $output);

        // Handle --More-- pagination
        $maxPages = 50;
        $page = 0;
        while ($page < $maxPages && preg_match('/--\s*[Mm]ore\s*--/', $output)) {
            $this->write(" "); // Space to continue
            usleep(300000);
            $more = $this->readUntilMatch($prompts, $waitTime);
            $output .= $more;
            $page++;
        }

        return $this->cleanOutput($output, $command);
    }

    /**
     * Execute a sequence of commands
     */
    public function executeCommands($commands, $waitTime = 3)
    {
        $outputs = [];
        foreach ($commands as $cmd) {
            $output = $this->sendCommand($cmd, $waitTime);
            $outputs[] = ['command' => $cmd, 'output' => $output];
        }
        return $outputs;
    }

    /**
     * Disconnect from OLT
     */
    public function disconnect()
    {
        if ($this->socket) {
            // Try to send exit/quit
            @$this->write("exit\r\n");
            usleep(200000);
            @$this->write("quit\r\n");
            usleep(200000);
            @fclose($this->socket);
            $this->socket = null;
        }
    }

    /**
     * Get debug log
     */
    public function getDebugLog()
    {
        return $this->debugLog;
    }

    /**
     * Check if connected
     */
    public function isConnected()
    {
        return $this->socket !== null && !feof($this->socket);
    }

    // ====================== INTERNAL ======================

    private function write($data)
    {
        if (!$this->socket) return false;
        return @fwrite($this->socket, $data);
    }

    private function readUntilMatch($patterns, $timeout = 5)
    {
        $buffer = '';
        $startTime = time();

        while ((time() - $startTime) < $timeout) {
            $meta = stream_get_meta_data($this->socket);
            if ($meta['timed_out'] || feof($this->socket)) break;

            $chunk = @fread($this->socket, 4096);
            if ($chunk === false || $chunk === '') {
                usleep(100000); // 100ms
                continue;
            }

            // Handle Telnet IAC sequences inline
            $chunk = $this->processIAC($chunk);
            $buffer .= $chunk;

            // Check if any pattern matches
            $cleanBuffer = $this->stripAnsiCodes($buffer);
            foreach ($patterns as $pattern) {
                if (stripos($cleanBuffer, $pattern) !== false) {
                    return $cleanBuffer;
                }
            }
        }

        return $this->stripAnsiCodes($buffer);
    }

    private function negotiateAndRead($timeout = 3)
    {
        $buffer = '';
        $startTime = time();

        while ((time() - $startTime) < $timeout) {
            $chunk = @fread($this->socket, 4096);
            if ($chunk === false || $chunk === '') {
                usleep(100000);
                continue;
            }
            $chunk = $this->processIAC($chunk);
            $buffer .= $chunk;

            if (strlen($buffer) > 0) {
                $clean = strtolower($this->stripAnsiCodes($buffer));
                if (strpos($clean, 'ogin') !== false || strpos($clean, 'sername') !== false || strpos($clean, 'user') !== false) {
                    break;
                }
            }
        }

        return $this->stripAnsiCodes($buffer);
    }

    private function processIAC($data)
    {
        $result = '';
        $len = strlen($data);
        $i = 0;

        while ($i < $len) {
            if ($data[$i] === self::IAC && ($i + 1) < $len) {
                $cmd = $data[$i + 1];

                if ($cmd === self::DO || $cmd === self::DONT) {
                    if (($i + 2) < $len) {
                        $opt = $data[$i + 2];
                        // Respond WONT to everything except SGA
                        if ($opt === self::OPT_SGA) {
                            $this->write(self::IAC . self::WILL . $opt);
                        } else {
                            $this->write(self::IAC . self::WONT . $opt);
                        }
                        $i += 3;
                        continue;
                    }
                } elseif ($cmd === self::WILL || $cmd === self::WONT) {
                    if (($i + 2) < $len) {
                        $opt = $data[$i + 2];
                        // Respond DONT to everything
                        $this->write(self::IAC . self::DONT . $opt);
                        $i += 3;
                        continue;
                    }
                } elseif ($cmd === self::SB) {
                    // Skip subnegotiation
                    $j = $i + 2;
                    while ($j < $len) {
                        if ($data[$j] === self::IAC && ($j + 1) < $len && $data[$j + 1] === self::SE) {
                            $j += 2;
                            break;
                        }
                        $j++;
                    }
                    $i = $j;
                    continue;
                } elseif ($cmd === self::IAC) {
                    // Escaped IAC
                    $result .= self::IAC;
                    $i += 2;
                    continue;
                } else {
                    $i += 2;
                    continue;
                }
            }

            $result .= $data[$i];
            $i++;
        }

        return $result;
    }

    private function stripAnsiCodes($text)
    {
        // Remove ANSI escape codes
        $text = preg_replace('/\x1B\[[0-9;]*[a-zA-Z]/', '', $text);
        // Remove other control characters except newline, tab, carriage return
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text);
        return $text;
    }

    private function cleanOutput($output, $command)
    {
        // Remove the echoed command from output
        $lines = explode("\n", $output);
        $cleaned = [];
        $foundCommand = false;

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if (!$foundCommand && strpos($trimmed, trim($command)) !== false) {
                $foundCommand = true;
                continue;
            }
            $cleaned[] = $line;
        }

        $result = implode("\n", $cleaned);
        // Remove trailing prompt
        $result = preg_replace('/[^\n]*[#>]\s*$/', '', $result);
        return trim($result);
    }

    private function getBrandPrompts($brand)
    {
        $prompts = ['#', '>', '$ '];

        switch (strtolower($brand)) {
            case 'zte':
                $prompts = array_merge($prompts, ['ZXA10#', 'ZXAN#', '(config)#', 'C300#', 'C320#', 'C600#']);
                break;
            case 'huawei':
                $prompts = array_merge($prompts, ['<', '>', 'MA5', 'huawei']);
                break;
            case 'hioso':
                $prompts = array_merge($prompts, ['(config)#', 'EPON#', 'GPON#', 'OLT#']);
                break;
            case 'vsol':
                $prompts = array_merge($prompts, ['V-SOL#', 'V1600#', '(config)#']);
                break;
            case 'cdata':
                $prompts = array_merge($prompts, ['CData#', 'FD16', '(config)#']);
                break;
            case 'bdcom':
                $prompts = array_merge($prompts, ['BDCOM#', 'GP36', '(config)#']);
                break;
            case 'hsgq':
                $prompts = array_merge($prompts, ['HSGQ#', '(config)#']);
                break;
        }

        return $prompts;
    }

    private function getDefaultPrompts()
    {
        return ['#', '>', '(config)#', '(config-if)#', '--More--', '$ '];
    }

    private function log($label, $content)
    {
        if ($this->debug) {
            $this->debugLog[] = [
                'time' => date('H:i:s'),
                'label' => $label,
                'content' => substr($content, 0, 2000)
            ];
        }
    }

    public function __destruct()
    {
        $this->disconnect();
    }
}
