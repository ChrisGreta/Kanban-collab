<?php
declare(strict_types=1);

namespace App\Support;

/** Validation serveur : aucune donnée n'est écrite sans passer par ici. */
final class Validator
{
    private array $errors = [];
    private array $clean = [];

    public function __construct(private readonly array $input) {}

    public static function make(array $input): self
    {
        return new self($input);
    }

    public function requireString(string $field, string $label, int $min = 1, int $max = 255): self
    {
        $value = $this->input[$field] ?? null;
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return $this->fail($field, "$label est obligatoire.");
        }
        if (!is_scalar($value)) {
            return $this->fail($field, "$label est invalide.");
        }
        $value = trim((string) $value);
        $length = mb_strlen($value);
        if ($length < $min) {
            return $this->fail($field, "$label doit contenir au moins $min caractère(s).");
        }
        if ($length > $max) {
            return $this->fail($field, "$label ne doit pas dépasser $max caractères.");
        }
        $this->clean[$field] = $value;
        return $this;
    }

    public function optionalString(string $field, string $label, int $max = 5000): self
    {
        $value = $this->input[$field] ?? null;
        if ($value === null) {
            $this->clean[$field] = null;
            return $this;
        }
        if (!is_scalar($value)) {
            return $this->fail($field, "$label est invalide.");
        }
        $value = trim((string) $value);
        if ($value === '') {
            $this->clean[$field] = null;
            return $this;
        }
        if (mb_strlen($value) > $max) {
            return $this->fail($field, "$label ne doit pas dépasser $max caractères.");
        }
        $this->clean[$field] = $value;
        return $this;
    }

    public function integer(string $field, string $label, ?int $min = null, ?int $max = null, mixed $default = null): self
    {
        $value = $this->input[$field] ?? $default;
        if ($value === null || $value === '') {
            $this->clean[$field] = null;
            return $this;
        }
        if (is_array($value) || !is_numeric($value)) {
            return $this->fail($field, "$label doit être un nombre.");
        }
        $value = (int) $value;
        if ($min !== null && $value < $min) {
            return $this->fail($field, "$label doit être supérieur ou égal à $min.");
        }
        if ($max !== null && $value > $max) {
            return $this->fail($field, "$label doit être inférieur ou égal à $max.");
        }
        $this->clean[$field] = $value;
        return $this;
    }

    public function boolean(string $field, bool $default = false): self
    {
        $value = $this->input[$field] ?? $default;
        if (is_bool($value)) {
            $this->clean[$field] = $value;
            return $this;
        }
        $this->clean[$field] = in_array((string) $value, ['1', 'true', 'on', 'yes', 'oui'], true);
        return $this;
    }

    public function color(string $field, string $label, string $default = '#64748b'): self
    {
        $value = (string) ($this->input[$field] ?? $default);
        if ($value === '') {
            $value = $default;
        }
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $value)) {
            return $this->fail($field, "$label doit être une couleur hexadécimale (#RRGGBB).");
        }
        $this->clean[$field] = strtolower($value);
        return $this;
    }

    /** Date au format YYYY-MM-DD, ou null si vide. */
    public function date(string $field, string $label): self
    {
        $value = $this->input[$field] ?? null;
        if ($value === null || $value === '') {
            $this->clean[$field] = null;
            return $this;
        }
        $value = substr(trim((string) $value), 0, 10);
        $date = \DateTimeImmutable::createFromFormat('Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            return $this->fail($field, "$label doit être une date valide (AAAA-MM-JJ).");
        }
        $this->clean[$field] = $date->format('Y-m-d');
        return $this;
    }

    /** Date et heure (échéance d'invitation), ou null. */
    public function datetime(string $field, string $label): self
    {
        $value = $this->input[$field] ?? null;
        if ($value === null || $value === '') {
            $this->clean[$field] = null;
            return $this;
        }
        $value = trim((string) $value);
        $timestamp = strtotime($value);
        if ($timestamp === false) {
            return $this->fail($field, "$label n'est pas une date valide.");
        }
        $this->clean[$field] = date('Y-m-d H:i:s', $timestamp);
        return $this;
    }

    public function in(string $field, string $label, array $allowed, mixed $default = null): self
    {
        $value = $this->input[$field] ?? $default;
        if (!in_array($value, $allowed, true)) {
            return $this->fail($field, "$label : valeur non autorisée.");
        }
        $this->clean[$field] = $value;
        return $this;
    }

    public function email(string $field, string $label): self
    {
        $value = trim((string) ($this->input[$field] ?? ''));
        if ($value === '') {
            $this->clean[$field] = null;
            return $this;
        }
        if (!filter_var($value, FILTER_VALIDATE_EMAIL) || mb_strlen($value) > 190) {
            return $this->fail($field, "$label n'est pas une adresse valide.");
        }
        $this->clean[$field] = mb_strtolower($value);
        return $this;
    }

    public function password(string $field, string $label = 'Le mot de passe'): self
    {
        $value = (string) ($this->input[$field] ?? '');
        if (mb_strlen($value) < 8) {
            return $this->fail($field, "$label doit contenir au moins 8 caractères.");
        }
        if (mb_strlen($value) > 200) {
            return $this->fail($field, "$label est trop long.");
        }
        $this->clean[$field] = $value;
        return $this;
    }

    /** Tableau d'identifiants entiers positifs. */
    public function idList(string $field, string $label): self
    {
        $values = $this->input[$field] ?? [];
        if (!is_array($values)) {
            return $this->fail($field, "$label doit être une liste.");
        }
        $this->clean[$field] = array_values(array_unique(array_filter(
            array_map('intval', $values),
            static fn(int $id): bool => $id > 0
        )));
        return $this;
    }

    private function fail(string $field, string $message): self
    {
        $this->errors[$field] = $message;
        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function validated(): array
    {
        return $this->clean;
    }

    public function value(string $field, mixed $default = null): mixed
    {
        return $this->clean[$field] ?? $default;
    }

    /** Lève une exception 422 avec le détail par champ (contrôleurs API). */
    public function validateOrFail(string $message = 'Données invalides.'): array
    {
        if ($this->fails()) {
            throw \App\Core\HttpException::unprocessable($message, $this->errors());
        }
        return $this->clean;
    }
}
