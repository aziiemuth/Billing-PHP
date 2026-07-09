<?php
/**
 * Pure PHP SNMP Client
 * Uses raw UDP sockets to communicate with SNMP agents
 * Supports SNMPv2c GET, GETNEXT, GETBULK, and WALK operations
 */

class PhpSnmpClient
{
    private $timeout;
    private $retries;
    private $requestId = 1;

    public function __construct($timeout = 5, $retries = 2)
    {
        $this->timeout = $timeout;
        $this->retries = $retries;
    }

    /**
     * SNMP GET - retrieve a single OID value
     */
    public function get($host, $community, $oid, $port = 161)
    {
        $packet = $this->buildGetRequest($community, $oid);
        $response = $this->sendPacket($host, $port, $packet);
        if ($response === false) return null;
        $parsed = $this->parseResponse($response);
        if (!empty($parsed)) {
            $first = reset($parsed);
            return $first;
        }
        return null;
    }

    /**
     * SNMP GET multiple OIDs
     */
    public function getMulti($host, $community, $oids, $port = 161)
    {
        $packet = $this->buildGetRequestMulti($community, $oids);
        $response = $this->sendPacket($host, $port, $packet);
        if ($response === false) return [];
        return $this->parseResponse($response);
    }

    /**
     * SNMP WALK - walk an OID tree
     */
    public function walk($host, $community, $rootOid, $port = 161, $maxResults = 2000)
    {
        $results = [];
        $currentOid = $rootOid;
        $count = 0;

        while ($count < $maxResults) {
            $packet = $this->buildGetNextRequest($community, $currentOid);
            $response = $this->sendPacket($host, $port, $packet);
            if ($response === false) break;

            $parsed = $this->parseResponse($response);
            if (empty($parsed)) break;

            foreach ($parsed as $oid => $value) {
                // Check if still within the tree
                if (strpos($oid, $rootOid) !== 0) {
                    return $results;
                }
                // End of MIB
                if ($value === 'endOfMibView' || $value === 'noSuchObject' || $value === 'noSuchInstance') {
                    return $results;
                }
                $results[$oid] = $value;
                $currentOid = $oid;
                $count++;
            }
        }

        return $results;
    }

    /**
     * SNMP GETBULK - efficient bulk retrieval (SNMPv2c)
     */
    public function getBulk($host, $community, $rootOid, $port = 161, $maxRepetitions = 50, $maxResults = 2000)
    {
        $results = [];
        $currentOid = $rootOid;
        $count = 0;

        while ($count < $maxResults) {
            $packet = $this->buildGetBulkRequest($community, $currentOid, 0, $maxRepetitions);
            $response = $this->sendPacket($host, $port, $packet);
            if ($response === false) break;

            $parsed = $this->parseResponse($response);
            if (empty($parsed)) break;

            $lastOid = null;
            $foundNew = false;

            foreach ($parsed as $oid => $value) {
                if (strpos($oid, $rootOid) !== 0) {
                    continue;
                }
                if ($value === 'endOfMibView' || $value === 'noSuchObject' || $value === 'noSuchInstance') {
                    continue;
                }
                if (!isset($results[$oid])) {
                    $results[$oid] = $value;
                    $foundNew = true;
                    $count++;
                }
                $lastOid = $oid;
            }

            if (!$foundNew || $lastOid === null) break;
            $currentOid = $lastOid;
        }

        return $results;
    }

    /**
     * Test connection by trying to read sysDescr
     */
    public function testConnection($host, $community, $port = 161)
    {
        $sysDescr = $this->get($host, $community, '1.3.6.1.2.1.1.1.0', $port);
        if ($sysDescr !== null) {
            return ['success' => true, 'sysDescr' => $sysDescr];
        }
        return ['success' => false, 'error' => 'No response from SNMP agent'];
    }

    // ====================== PACKET BUILDERS ======================

    private function buildGetRequest($community, $oid)
    {
        $rid = $this->requestId++;
        $encodedOid = $this->encodeOid($oid);
        // NULL value
        $varbind = $this->encodeSequence($encodedOid . "\x05\x00");
        $varbindList = $this->encodeSequence($varbind);
        // Request ID, Error Status, Error Index
        $pdu = $this->encodeInteger($rid) . $this->encodeInteger(0) . $this->encodeInteger(0) . $varbindList;
        // PDU type 0xA0 = GetRequest
        $encodedPdu = $this->encodeTlv(0xA0, $pdu);
        // Version (SNMPv2c = 1)
        $version = $this->encodeInteger(1);
        $comm = $this->encodeOctetString($community);
        $message = $this->encodeSequence($version . $comm . $encodedPdu);
        return $message;
    }

    private function buildGetRequestMulti($community, $oids)
    {
        $rid = $this->requestId++;
        $varbinds = '';
        foreach ($oids as $oid) {
            $encodedOid = $this->encodeOid($oid);
            $varbinds .= $this->encodeSequence($encodedOid . "\x05\x00");
        }
        $varbindList = $this->encodeSequence($varbinds);
        $pdu = $this->encodeInteger($rid) . $this->encodeInteger(0) . $this->encodeInteger(0) . $varbindList;
        $encodedPdu = $this->encodeTlv(0xA0, $pdu);
        $version = $this->encodeInteger(1);
        $comm = $this->encodeOctetString($community);
        return $this->encodeSequence($version . $comm . $encodedPdu);
    }

    private function buildGetNextRequest($community, $oid)
    {
        $rid = $this->requestId++;
        $encodedOid = $this->encodeOid($oid);
        $varbind = $this->encodeSequence($encodedOid . "\x05\x00");
        $varbindList = $this->encodeSequence($varbind);
        $pdu = $this->encodeInteger($rid) . $this->encodeInteger(0) . $this->encodeInteger(0) . $varbindList;
        // PDU type 0xA1 = GetNextRequest
        $encodedPdu = $this->encodeTlv(0xA1, $pdu);
        $version = $this->encodeInteger(1);
        $comm = $this->encodeOctetString($community);
        return $this->encodeSequence($version . $comm . $encodedPdu);
    }

    private function buildGetBulkRequest($community, $oid, $nonRepeaters = 0, $maxRepetitions = 50)
    {
        $rid = $this->requestId++;
        $encodedOid = $this->encodeOid($oid);
        $varbind = $this->encodeSequence($encodedOid . "\x05\x00");
        $varbindList = $this->encodeSequence($varbind);
        $pdu = $this->encodeInteger($rid) . $this->encodeInteger($nonRepeaters) . $this->encodeInteger($maxRepetitions) . $varbindList;
        // PDU type 0xA5 = GetBulkRequest
        $encodedPdu = $this->encodeTlv(0xA5, $pdu);
        $version = $this->encodeInteger(1);
        $comm = $this->encodeOctetString($community);
        return $this->encodeSequence($version . $comm . $encodedPdu);
    }

    // ====================== BER/DER ENCODING ======================

    private function encodeLength($length)
    {
        if ($length < 0x80) {
            return chr($length);
        } elseif ($length < 0x100) {
            return "\x81" . chr($length);
        } elseif ($length < 0x10000) {
            return "\x82" . chr(($length >> 8) & 0xFF) . chr($length & 0xFF);
        }
        return "\x83" . chr(($length >> 16) & 0xFF) . chr(($length >> 8) & 0xFF) . chr($length & 0xFF);
    }

    private function encodeTlv($tag, $value)
    {
        return chr($tag) . $this->encodeLength(strlen($value)) . $value;
    }

    private function encodeSequence($content)
    {
        return $this->encodeTlv(0x30, $content);
    }

    private function encodeInteger($value)
    {
        if ($value == 0) {
            return "\x02\x01\x00";
        }

        $bytes = '';
        $negative = $value < 0;
        $absVal = abs($value);

        while ($absVal > 0) {
            $bytes = chr($absVal & 0xFF) . $bytes;
            $absVal >>= 8;
        }

        if ($negative) {
            // Two's complement
            $result = '';
            $carry = 1;
            for ($i = strlen($bytes) - 1; $i >= 0; $i--) {
                $byte = ord($bytes[$i]) ^ 0xFF;
                $byte += $carry;
                $carry = ($byte > 0xFF) ? 1 : 0;
                $result = chr($byte & 0xFF) . $result;
            }
            $bytes = $result;
            if ((ord($bytes[0]) & 0x80) === 0) {
                $bytes = "\xFF" . $bytes;
            }
        } else {
            if (ord($bytes[0]) & 0x80) {
                $bytes = "\x00" . $bytes;
            }
        }

        return "\x02" . $this->encodeLength(strlen($bytes)) . $bytes;
    }

    private function encodeOctetString($value)
    {
        return "\x04" . $this->encodeLength(strlen($value)) . $value;
    }

    private function encodeOid($oid)
    {
        $oid = ltrim($oid, '.');
        $parts = explode('.', $oid);
        $parts = array_map('intval', $parts);

        if (count($parts) < 2) return "\x06\x01\x00";

        // First two components encoded as 40*X + Y
        $encoded = chr(40 * $parts[0] + $parts[1]);

        for ($i = 2; $i < count($parts); $i++) {
            $val = $parts[$i];
            if ($val < 128) {
                $encoded .= chr($val);
            } else {
                $bytes = [];
                while ($val > 0) {
                    array_unshift($bytes, $val & 0x7F);
                    $val >>= 7;
                }
                for ($j = 0; $j < count($bytes) - 1; $j++) {
                    $encoded .= chr($bytes[$j] | 0x80);
                }
                $encoded .= chr($bytes[count($bytes) - 1]);
            }
        }

        return "\x06" . $this->encodeLength(strlen($encoded)) . $encoded;
    }

    // ====================== RESPONSE PARSING ======================

    private function parseResponse($data)
    {
        $results = [];
        $offset = 0;
        $parsed = $this->decodeTlv($data, $offset);
        if (!$parsed || $parsed['tag'] !== 0x30) return $results;

        $inner = $parsed['value'];
        $pos = 0;

        // Version
        $version = $this->decodeTlv($inner, $pos);
        $pos += $version['total_length'];

        // Community
        $community = $this->decodeTlv($inner, $pos);
        $pos += $community['total_length'];

        // PDU
        $pdu = $this->decodeTlv($inner, $pos);
        if (!$pdu) return $results;

        $pduData = $pdu['value'];
        $pduPos = 0;

        // Request ID
        $reqId = $this->decodeTlv($pduData, $pduPos);
        $pduPos += $reqId['total_length'];

        // Error status
        $errStatus = $this->decodeTlv($pduData, $pduPos);
        $pduPos += $errStatus['total_length'];

        // Error index
        $errIndex = $this->decodeTlv($pduData, $pduPos);
        $pduPos += $errIndex['total_length'];

        // Varbind list
        $varbindList = $this->decodeTlv($pduData, $pduPos);
        if (!$varbindList || $varbindList['tag'] !== 0x30) return $results;

        $vbData = $varbindList['value'];
        $vbPos = 0;

        while ($vbPos < strlen($vbData)) {
            $varbind = $this->decodeTlv($vbData, $vbPos);
            if (!$varbind || $varbind['tag'] !== 0x30) break;
            $vbPos += $varbind['total_length'];

            $vbInner = $varbind['value'];
            $vbInnerPos = 0;

            // OID
            $oidTlv = $this->decodeTlv($vbInner, $vbInnerPos);
            if (!$oidTlv) continue;
            $vbInnerPos += $oidTlv['total_length'];
            $oidStr = $this->decodeOid($oidTlv['raw_value']);

            // Value
            $valTlv = $this->decodeTlv($vbInner, $vbInnerPos);
            if (!$valTlv) continue;

            $value = $this->decodeValue($valTlv);
            $results[$oidStr] = $value;
        }

        return $results;
    }

    private function decodeTlv($data, $offset)
    {
        if ($offset >= strlen($data)) return null;

        $tag = ord($data[$offset]);
        $offset++;
        $startOffset = $offset - 1;

        // Length
        $lenByte = ord($data[$offset]);
        $offset++;

        if ($lenByte < 0x80) {
            $length = $lenByte;
        } elseif ($lenByte === 0x81) {
            $length = ord($data[$offset]);
            $offset++;
        } elseif ($lenByte === 0x82) {
            $length = (ord($data[$offset]) << 8) | ord($data[$offset + 1]);
            $offset += 2;
        } elseif ($lenByte === 0x83) {
            $length = (ord($data[$offset]) << 16) | (ord($data[$offset + 1]) << 8) | ord($data[$offset + 2]);
            $offset += 3;
        } else {
            return null;
        }

        if ($offset + $length > strlen($data)) {
            $length = strlen($data) - $offset;
        }

        $value = substr($data, $offset, $length);
        $totalLength = $offset - $startOffset + $length;

        return [
            'tag' => $tag,
            'length' => $length,
            'value' => $value,
            'raw_value' => $value,
            'total_length' => $totalLength
        ];
    }

    private function decodeOid($data)
    {
        if (strlen($data) === 0) return '';

        $first = ord($data[0]);
        $oid = intdiv($first, 40) . '.' . ($first % 40);

        $val = 0;
        for ($i = 1; $i < strlen($data); $i++) {
            $byte = ord($data[$i]);
            $val = ($val << 7) | ($byte & 0x7F);
            if (($byte & 0x80) === 0) {
                $oid .= '.' . $val;
                $val = 0;
            }
        }

        return $oid;
    }

    private function decodeValue($tlv)
    {
        switch ($tlv['tag']) {
            case 0x02: // INTEGER
                return $this->decodeIntegerValue($tlv['raw_value']);

            case 0x04: // OCTET STRING
                $val = $tlv['raw_value'];
                // Check if it's printable
                if (ctype_print($val) || $val === '') {
                    return trim($val);
                }
                // Return as hex-formatted MAC or SN
                return strtoupper(bin2hex($val));

            case 0x05: // NULL
                return null;

            case 0x06: // OID
                return $this->decodeOid($tlv['raw_value']);

            case 0x40: // IpAddress
                if (strlen($tlv['raw_value']) === 4) {
                    return ord($tlv['raw_value'][0]) . '.' . ord($tlv['raw_value'][1]) . '.' . ord($tlv['raw_value'][2]) . '.' . ord($tlv['raw_value'][3]);
                }
                return '';

            case 0x41: // Counter32
            case 0x42: // Gauge32 / Unsigned32
            case 0x43: // TimeTicks
            case 0x46: // Counter64
                return $this->decodeUnsignedValue($tlv['raw_value']);

            case 0x80: // noSuchObject
                return 'noSuchObject';

            case 0x81: // noSuchInstance
                return 'noSuchInstance';

            case 0x82: // endOfMibView
                return 'endOfMibView';

            default:
                // Try as integer for unknown types
                if (strlen($tlv['raw_value']) <= 4) {
                    return $this->decodeUnsignedValue($tlv['raw_value']);
                }
                return bin2hex($tlv['raw_value']);
        }
    }

    private function decodeIntegerValue($data)
    {
        if (strlen($data) === 0) return 0;

        $negative = (ord($data[0]) & 0x80) !== 0;
        $value = 0;

        for ($i = 0; $i < strlen($data); $i++) {
            $value = ($value << 8) | ord($data[$i]);
        }

        if ($negative) {
            $value = $value - (1 << (8 * strlen($data)));
        }

        return $value;
    }

    private function decodeUnsignedValue($data)
    {
        $value = 0;
        for ($i = 0; $i < strlen($data); $i++) {
            $value = ($value << 8) | ord($data[$i]);
        }
        return $value;
    }

    // ====================== NETWORK ======================

    private function sendPacket($host, $port, $packet)
    {
        for ($retry = 0; $retry <= $this->retries; $retry++) {
            $socket = @socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
            if ($socket === false) return false;

            socket_set_option($socket, SOL_SOCKET, SO_RCVTIMEO, ['sec' => $this->timeout, 'usec' => 0]);
            socket_set_option($socket, SOL_SOCKET, SO_SNDTIMEO, ['sec' => $this->timeout, 'usec' => 0]);

            $sent = @socket_sendto($socket, $packet, strlen($packet), 0, $host, $port);
            if ($sent === false) {
                socket_close($socket);
                continue;
            }

            $buf = '';
            $from = '';
            $fromPort = 0;
            $received = @socket_recvfrom($socket, $buf, 65535, 0, $from, $fromPort);
            socket_close($socket);

            if ($received !== false && $received > 0) {
                return $buf;
            }
        }

        return false;
    }
}
