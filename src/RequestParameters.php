<?php

namespace GlpiPlugin\Compras;

final class RequestParameters
{
    private function __construct(
        public readonly ?string $competencia,
        public readonly ?string $dataInicio,
        public readonly ?string $dataFim,
        public readonly ?string $dataAprovacaoInicio,
        public readonly ?string $dataAprovacaoFim,
        public readonly ?string $local = null,
        public readonly ?string $fornecedor = null,
        public readonly ?string $status = null,
        public readonly ?string $unidadeDestino = null
    ) {
    }

    public static function fromQuery(array $query): self
    {
        $competencia = self::optionalString($query, 'competencia');
        $inicioRaw = self::optionalString($query, 'data_inicio');
        $fimRaw = self::optionalString($query, 'data_fim');
        $aprovacaoInicioRaw = self::optionalString($query, 'data_aprovacao_inicio');
        $aprovacaoFimRaw = self::optionalString($query, 'data_aprovacao_fim');
        $local = self::optionalString($query, 'local') ?? self::optionalString($query, 'local_de_uso');
        $fornecedor = self::optionalString($query, 'fornecedor');
        $status = self::optionalString($query, 'status');
        $unidadeDestino = self::optionalString($query, 'unidade_destino') ?? self::optionalString($query, 'unidade');

        $dataInicio = self::dateTime($inicioRaw, false);
        if ($inicioRaw !== null && $dataInicio === null) {
            throw new ApiException(
                "Formato de data de abertura inicial inválido. Use DD/MM/AAAA ou YYYY-MM-DD HH:mm em 'data_inicio'.",
                400,
                'INVALID_DATE'
            );
        }

        $dataFim = self::dateTime($fimRaw, true);
        if ($fimRaw !== null && $dataFim === null) {
            throw new ApiException(
                "Formato de data de abertura final inválido. Use DD/MM/AAAA ou YYYY-MM-DD HH:mm em 'data_fim'.",
                400,
                'INVALID_DATE'
            );
        }

        $aprovacaoInicio = self::dateTime($aprovacaoInicioRaw, false);
        if ($aprovacaoInicioRaw !== null && $aprovacaoInicio === null) {
            throw new ApiException(
                "Formato de data de aprovação inicial inválido. Use DD/MM/AAAA ou YYYY-MM-DD HH:mm em 'data_aprovacao_inicio'.",
                400,
                'INVALID_APPROVAL_DATE'
            );
        }

        $aprovacaoFim = self::dateTime($aprovacaoFimRaw, true);
        if ($aprovacaoFimRaw !== null && $aprovacaoFim === null) {
            throw new ApiException(
                "Formato de data de aprovação final inválido. Use DD/MM/AAAA ou YYYY-MM-DD HH:mm em 'data_aprovacao_fim'.",
                400,
                'INVALID_APPROVAL_DATE'
            );
        }

        $hasApprovalDates = $aprovacaoInicioRaw !== null || $aprovacaoFimRaw !== null;
        $hasOpeningDates = $inicioRaw !== null || $fimRaw !== null;
        if ($hasApprovalDates && !$hasOpeningDates) {
            $competencia = null;
        }

        return new self(
            $competencia,
            $dataInicio,
            $dataFim,
            $aprovacaoInicio,
            $aprovacaoFim,
            $local,
            $fornecedor,
            $status,
            $unidadeDestino
        );
    }

    private static function optionalString(array $query, string $key): ?string
    {
        if (!isset($query[$key]) || is_array($query[$key])) {
            return null;
        }
        $value = trim((string) $query[$key]);
        return $value === '' ? null : $value;
    }

    private static function dateTime(?string $value, bool $end): ?string
    {
        if ($value === null) {
            return null;
        }

        foreach (['!Y-m-d H:i:s', '!Y-m-d H:i', '!Y-m-d', '!d/m/Y', '!d-m-Y'] as $format) {
            $date = \DateTimeImmutable::createFromFormat($format, $value);
            $errors = \DateTimeImmutable::getLastErrors();
            if ($date !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                $hasTime = str_contains($format, 'H:i');
                if (!$hasTime) {
                    $date = $end ? $date->setTime(23, 59, 59) : $date->setTime(0, 0, 0);
                }
                return $date->format('Y-m-d H:i:s');
            }
        }

        return null;
    }
}
