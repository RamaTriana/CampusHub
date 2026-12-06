<?php

declare(strict_types=1);

namespace CampusHub\Core;

final class Response
{
    public function __construct(
        private string $body = '',
        private int $status = 200,
        private array $headers = []
    ) {
    }

    public static function html(string $body, int $status = 200): self
    {
        return new self($body, $status, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    public static function text(string $body, int $status = 200): self
    {
        return new self($body, $status, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public static function redirect(string $location, int $status = 302): self
    {
        return new self('', $status, ['Location' => $location]);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function body(): string
    {
        return $this->body;
    }

    public function headers(): array
    {
        return $this->headers;
    }

    public function send(): void
    {
        http_response_code($this->status);
        header_remove('X-Powered-By');

        foreach ($this->headersWithSecurityDefaults() as $name => $value) {
            header($name . ': ' . $value);
        }

        echo $this->body;
    }

    /** @return array<string, string> */
    public function headersWithSecurityDefaults(): array
    {
        $headers = $this->headers;
        $present = array_change_key_case($headers, CASE_LOWER);

        foreach (SecurityHeaders::defaults() as $name => $value) {
            if (!array_key_exists(strtolower($name), $present)) {
                $headers[$name] = $value;
            }
        }

        return $headers;
    }
}
