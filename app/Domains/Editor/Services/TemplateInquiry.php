<?php

declare(strict_types=1);

namespace App\Domains\Editor\Services;

use App\Domains\Users\Services\CloudMsg;
use App\Domains\Users\Services\CloudMsgSettings;

final class TemplateInquiry
{
    public function whatsappPhone(): ?string
    {
        $phone = CloudMsgSettings::get('admin_phone');

        return is_string($phone) ? CloudMsg::phone($phone) : null;
    }
}
