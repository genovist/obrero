<?php

namespace Tests;

use CBOR\ByteStringObject;
use CBOR\MapObject;
use CBOR\NegativeIntegerObject;
use CBOR\TextStringObject;
use CBOR\UnsignedIntegerObject;
use OpenSSLAsymmetricKey;

/** A software phone that makes and uses passkeys, so tests run the real signature checks. */
class FakePhone
{
    private OpenSSLAsymmetricKey $key;

    private string $id;

    private string $userHandle = '';

    private int $uses = 0;

    /** False acts like a phone that only noticed a tap, with no face, fingerprint or PIN. */
    public bool $unlocked = true;

    public function __construct(public string $origin, private string $host)
    {
        $this->key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        $this->id = random_bytes(16);
    }

    public function create(array $options): array
    {
        $this->userHandle = self::decode($options['user']['id']);
        $ec = openssl_pkey_get_details($this->key)['ec'];
        $publicKey = MapObject::create()
            ->add(UnsignedIntegerObject::create(1), UnsignedIntegerObject::create(2))
            ->add(UnsignedIntegerObject::create(3), NegativeIntegerObject::create(-7))
            ->add(NegativeIntegerObject::create(-1), UnsignedIntegerObject::create(1))
            ->add(NegativeIntegerObject::create(-2), ByteStringObject::create(str_pad($ec['x'], 32, "\0", STR_PAD_LEFT)))
            ->add(NegativeIntegerObject::create(-3), ByteStringObject::create(str_pad($ec['y'], 32, "\0", STR_PAD_LEFT)));
        $authData = $this->authData(0x40).str_repeat("\0", 16).pack('n', strlen($this->id)).$this->id.$publicKey;
        $attestation = MapObject::create()
            ->add(TextStringObject::create('fmt'), TextStringObject::create('none'))
            ->add(TextStringObject::create('attStmt'), MapObject::create())
            ->add(TextStringObject::create('authData'), ByteStringObject::create($authData));

        return $this->credential([
            'clientDataJSON' => $this->clientData('webauthn.create', $options['challenge']),
            'attestationObject' => (string) $attestation,
        ]);
    }

    public function get(array $options): array
    {
        $this->uses++;
        $client = $this->clientData('webauthn.get', $options['challenge']);
        $authData = $this->authData();
        openssl_sign($authData.hash('sha256', $client, true), $signature, $this->key, OPENSSL_ALGO_SHA256);

        return $this->credential([
            'clientDataJSON' => $client, 'authenticatorData' => $authData,
            'signature' => $signature, 'userHandle' => $this->userHandle,
        ]);
    }

    private function authData(int $flags = 0): string
    {
        return hash('sha256', $this->host, true).chr($flags | 0x01 | ($this->unlocked ? 0x04 : 0)).pack('N', $this->uses);
    }

    private function clientData(string $type, string $challenge): string
    {
        return json_encode(['type' => $type, 'challenge' => $challenge, 'origin' => $this->origin, 'crossOrigin' => false], JSON_UNESCAPED_SLASHES);
    }

    private function credential(array $response): array
    {
        return ['id' => self::encode($this->id), 'rawId' => self::encode($this->id), 'type' => 'public-key', 'response' => array_map(self::encode(...), $response)];
    }

    private static function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    private static function decode(string $text): string
    {
        return base64_decode(strtr($text, '-_', '+/'));
    }
}
