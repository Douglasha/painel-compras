<?php

namespace GlpiPlugin\Compras;

use Auth;
use GLPIKey;
use Glpi\Http\Request;
use Glpi\OAuth\Server;
use Session;
use Throwable;
use User;

final class Authenticator
{
    public static function authenticate(): void
    {
        $sessionToken = self::header('Session-Token');
        $authorization = self::header('Authorization');
        if ($authorization === '' && ($accessToken = self::header('Access-Token')) !== '') {
            $authorization = 'Bearer ' . $accessToken;
        }

        if ($sessionToken !== '') {
            self::fromSessionToken($sessionToken);
        } elseif (preg_match('/^Bearer\s+\S+$/i', $authorization) === 1) {
            self::fromOAuth($authorization);
        } else {
            throw new ApiException(
                'Informe Session-Token, Authorization: Bearer <access_token> ou Access-Token.',
                401,
                'AUTHENTICATION_REQUIRED'
            );
        }

        if (!Session::getLoginUserID()) {
            throw new ApiException('A sessão do GLPI expirou ou não é válida.', 401, 'SESSION_EXPIRED');
        }
        if (!Session::haveRight('ticket', READ)) {
            throw new ApiException('O usuário não possui permissão para visualizar chamados.', 403, 'FORBIDDEN');
        }
    }

    private static function fromSessionToken(string $encryptedToken): void
    {
        try {
            $decoded = base64_decode($encryptedToken, true);
            if ($decoded === false) {
                throw new \RuntimeException('Token inválido.');
            }
            $sessionId = (string) (new GLPIKey())->decrypt($decoded);
        } catch (Throwable) {
            throw new ApiException('Session-Token inválido.', 401, 'SESSION_TOKEN_INVALID');
        }

        if ($sessionId === '' || preg_match('/^[A-Za-z0-9,-]+$/', $sessionId) !== 1) {
            throw new ApiException('Session-Token inválido.', 401, 'SESSION_TOKEN_INVALID');
        }
        self::startSession($sessionId);
        Session::loadLanguage();
    }

    private static function fromOAuth(string $authorization): void
    {
        $headers = ['Authorization' => $authorization];
        foreach (['GLPI-Profile', 'GLPI-Entity', 'GLPI-Entity-Recursive', 'Accept-Language'] as $name) {
            if (($value = self::header($name)) !== '') {
                $headers[$name] = $value;
            }
        }

        try {
            $client = Server::validateAccessToken(new Request('GET', '/Plugins/Compras/FilterTickets', $headers, ''));
        } catch (Throwable) {
            throw new ApiException('Access token inválido ou expirado.', 401, 'ACCESS_TOKEN_INVALID');
        }
        if (!in_array('api', $client['scopes'] ?? [], true)) {
            throw new ApiException('O access token não possui o escopo api.', 403, 'OAUTH_SCOPE_REQUIRED');
        }

        $userId = (int) ($client['user_id'] ?? 0);
        if ($userId <= 0) {
            throw new ApiException('O access token não representa um usuário válido.', 401, 'OAUTH_USER_INVALID');
        }
        $sessionId = 'comprasoauth-' . substr(hash_hmac(
            'sha256',
            (string) ($client['client_id'] ?? '') . ':' . $userId,
            (new GLPIKey())->get()
        ), 0, 48);
        self::startSession($sessionId);

        if ((int) Session::getLoginUserID() !== $userId) {
            $auth = new Auth();
            $auth->auth_succeded = true;
            $auth->user = new User();
            if (!$auth->user->getFromDB($userId)) {
                throw new ApiException('Usuário do access token não encontrado.', 401, 'OAUTH_USER_INVALID');
            }
            Session::init($auth);
            $context = $_SESSION;
            Session::destroy();
            self::startSession($sessionId);
            $_SESSION = $context;
            $_SESSION['valid_id'] = $sessionId;
        }

        $profile = self::header('GLPI-Profile');
        if ($profile !== '' && ctype_digit($profile)) {
            Session::changeProfile((int) $profile);
        }
        $entity = self::header('GLPI-Entity');
        if ($entity !== '' && ctype_digit($entity)) {
            Session::changeActiveEntities((int) $entity, strtolower(self::header('GLPI-Entity-Recursive')) === 'true');
        }
        Session::loadLanguage();
    }

    private static function startSession(string $sessionId): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        session_id($sessionId);
        Session::start();
    }

    private static function header(string $name): string
    {
        $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        if (($value = trim((string) ($_SERVER[$serverKey] ?? ''))) !== '') {
            return $value;
        }
        if (strcasecmp($name, 'Authorization') === 0) {
            foreach (['REDIRECT_HTTP_AUTHORIZATION', 'AUTHORIZATION'] as $key) {
                if (($value = trim((string) ($_SERVER[$key] ?? ''))) !== '') {
                    return $value;
                }
            }
        }
        if (function_exists('getallheaders')) {
            foreach ((array) getallheaders() as $headerName => $headerValue) {
                if (strcasecmp((string) $headerName, $name) === 0) {
                    return trim((string) $headerValue);
                }
            }
        }
        return '';
    }
}
