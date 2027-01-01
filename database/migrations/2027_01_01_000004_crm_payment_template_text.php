<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** WhatsApp text for libraries that registered but did not pay: library name, web login, demo account, app link. */
return new class extends Migration
{
    private const NAME = 'Complete your payment';

    private const BODY = <<<'TXT'
Hi {name}, your library is registered on Libraro but the plan is not active yet.

Complete the payment here to start using it: web login link: https://libraro.in/library/login

Username : demoaccount@gmail.com
Password : 987654321

Download app and check :
https://play.google.com/store/apps/details?id=com.techito.libraro

Need help? Just reply to this message. — Pawan Rathore, Libraro
TXT;

    private const OLD_BODY = "Hi {name}, your library *{library}* is registered on Libraro but the plan is not active yet.\n\nComplete the payment here to start using it: {login_link}\n\nNeed help? Just reply to this message. — {agent}, Libraro";

    public function up(): void
    {
        $this->write(self::BODY);
    }

    public function down(): void
    {
        $this->write(self::OLD_BODY);
    }

    private function write(string $body): void
    {
        DB::table('crm_templates')
            ->where('channel', 'whatsapp')
            ->where('name', self::NAME)
            ->update(['body' => $body, 'updated_at' => now()]);
    }
};
