<?php

enum VersionStatus: int {
    case NOT_MANDATORY = 1;
    case MANDATORY = 2;
    case APP_STOP = 3;
    case STABLE = 4;

    public function label(): string {
        return match($this) {
            self::NOT_MANDATORY => 'غير إجباري',
            self::MANDATORY => 'إجباري',
            self::APP_STOP => 'توقف التطبيق',
            self::STABLE => 'مستقر',
        };
    }
}
