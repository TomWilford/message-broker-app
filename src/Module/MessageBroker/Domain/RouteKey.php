<?php

namespace Wilf\MessageBrokerApp\Module\MessageBroker\Domain;

enum RouteKey: string
{
    case IMAGE_RESIZE  = 'app.v1.image.resize';
    case IMAGE_CONVERT  = 'app.v1.image.convert';
    case EMAIL_WELCOME  = 'app.v1.email.welcome';
    case SMS_2fA    = 'app.v1.sms.2fa';
    case REPORT_EXPORT_EXCEL = 'app.v1.report.exportExcel';

    public function getAppName(): AppName
    {
        return match ($this) {
            default => AppName::APP,
        };
    }

    public function getVersion(): Version
    {
        return match ($this) {
            default => Version::VERSION_1,
        };
    }

    public function getQueueName(): QueueName
    {
        return match ($this) {
            self::IMAGE_CONVERT, self::IMAGE_RESIZE => QueueName::IMAGE,
            self::EMAIL_WELCOME => QueueName::EMAIL,
            self::SMS_2fA => QueueName::SMS,
            self::REPORT_EXPORT_EXCEL => QueueName::REPORT,
        };
    }

    public function getQueueString(): string
    {
        return $this->getAppName()->value . '.' . $this->getVersion()->value . '.' . $this->getQueueName()->value;
    }

    public function getBindingString(): string
    {
        return $this->getQueueString() . '.*';
    }

    public static function getQueueWithBinding(): array
    {
        $result = [];
        foreach (self::cases() as $case) {
            $string = $case->getQueueString();
            if (!in_array($string, $result)) {
                $result[$case->getQueueString()] = $case->getBindingString();
            }
        }
        return $result;
    }
}
