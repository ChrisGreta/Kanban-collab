<?php
declare(strict_types=1);

namespace App\Core;

/** Exception HTTP : 403, 404, 422… portées depuis les modèles. */
class HttpException extends \RuntimeException
{
    public function __construct(
        private readonly int $httpStatus,
        string $message = '',
        private readonly array $context = []
    ) {
        parent::__construct($message !== '' ? $message : self::defaultMessage($httpStatus), $httpStatus);
    }

    public function status(): int
    {
        return $this->httpStatus;
    }

    public function context(): array
    {
        return $this->context;
    }

    public static function notFound(string $message = 'Ressource introuvable.'): self
    {
        return new self(404, $message);
    }

    public static function forbidden(string $message = 'Accès refusé.'): self
    {
        return new self(403, $message);
    }

    public static function unauthorized(string $message = 'Authentification requise.'): self
    {
        return new self(401, $message);
    }

    public static function unprocessable(string $message = 'Données invalides.', array $context = []): self
    {
        return new self(422, $message, $context);
    }

    public static function tooManyRequests(string $message = 'Trop de tentatives. Réessayez dans quelques minutes.'): self
    {
        return new self(429, $message);
    }

    private static function defaultMessage(int $status): string
    {
        return match ($status) {
            400 => 'Requête invalide.',
            401 => 'Authentification requise.',
            403 => 'Accès refusé.',
            404 => 'Ressource introuvable.',
            409 => 'Conflit de données.',
            419 => 'Session expirée.',
            422 => 'Données invalides.',
            429 => 'Trop de requêtes.',
            default => 'Erreur serveur.',
        };
    }
}
