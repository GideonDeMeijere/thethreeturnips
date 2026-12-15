<?php
declare(strict_types=1);

namespace Kennel\Http;

final class Response
{
    /** @param string[] $headers */
    public function __construct(public int $status = 200, public string $body = '', public array $headers = [], public ?string $file = null)
    {
    }

    public static function html(string $body, int $status = 200): self
    {
        return new self($status, $body, ['Content-Type: text/html; charset=utf-8']);
    }

    public static function redirect(string $to, int $status = 303): self
    {
        return new self($status, '', ['Location: ' . $to]);
    }

    public static function json(array $data, int $status = 200): self
    {
        return new self($status, (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ['Content-Type: application/json; charset=utf-8', 'Cache-Control: no-store']);
    }

    public static function file(string $path, string $mime): self
    {
        $etag = '"' . md5($path . filemtime($path) . filesize($path)) . '"';
        return new self(200, '', [
            'Content-Type: ' . $mime,
            'Content-Length: ' . filesize($path),
            'ETag: ' . $etag,
            'Cache-Control: public, max-age=31536000, immutable',
        ], $path);
    }

    public function withHeader(string $h): self
    {
        $this->headers[] = $h;
        return $this;
    }

    public function send(bool $headOnly = false): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $h) {
            header($h);
        }
        if ($this->file !== null) {
            $etag = null;
            foreach ($this->headers as $h) {
                if (str_starts_with($h, 'ETag: ')) {
                    $etag = substr($h, 6);
                }
            }
            if ($etag !== null && ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
                http_response_code(304);
                return;
            }
            if (!$headOnly) {
                readfile($this->file);
            }
            return;
        }
        if (!$headOnly) {
            echo $this->body;
        }
    }
}
