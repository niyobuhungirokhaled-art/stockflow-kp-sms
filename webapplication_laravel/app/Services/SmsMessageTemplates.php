<?php

namespace App\Services;

use App\Models\User;

class SmsMessageTemplates
{
    public static function introduction(string $name = ''): string
    {
        $name = self::name($name);

        return "Habari{$name}! Biashara yako inahitaji taarifa sahihi ili ikue. Karibu StockFlow, mfumo wa kusimamia biashara yako sehemu moja kupitia simu au kompyuta.\n\n"
            .self::businessFeatures()."\n\n"
            ."Fuatilia kinachoingia na kutoka, tambua faida na gharama, na fanya maamuzi kwa kutumia ripoti badala ya kubahatisha. StockFlow inafaa kwa maduka, biashara za huduma na hoteli.\n\n"
            ."Jisajili na uone jinsi StockFlow inavyoweza kurahisisha biashara yako: https://www.stockflow.world\n"
            ."Unahitaji maelezo au msaada wa kuanza? Wasiliana nasi: 0622080947 / 0746118221. StockFlow - biashara yako, taarifa zako, udhibiti wako.";
    }

    public static function welcome(User $user): string
    {
        $name = self::name($user->name ?? '');
        if ($user->role === 'customer') {
            return "Karibu StockFlow{$name}! Asante kwa kujisajili. Akaunti yako iko tayari kwa kuagiza na kufuatilia oda zako kwa urahisi.\n\n"
                ."StockFlow inaunganisha huduma za kuagiza na usimamizi wa biashara. Kwa mwenye biashara, mfumo unasaidia kufuatilia mauzo, stoo, manunuzi, matumizi, madeni na ripoti za faida sehemu moja kupitia simu au kompyuta.\n\n"
                ."Ingia uanze kutumia akaunti yako: https://www.stockflow.world\n"
                ."Kwa maelezo kuhusu mfumo au msaada wa kutumia akaunti yako, wasiliana nasi: 0622080947 / 0746118221. Tunafurahi kuwa nawe StockFlow!";
        }

        return "Karibu StockFlow{$name}! Asante kwa kujisajili. Akaunti yako ya biashara iko tayari; hatua yako ya kwanza kuelekea usimamizi wenye taarifa sahihi imeanza.\n\n"
            .self::businessFeatures()."\n\n"
            ."Tumia simu au kompyuta kuona mwenendo wa biashara yako, kufuatilia gharama na kufanya maamuzi kwa kutumia ripoti. Huduma zinazopatikana hutegemea kifurushi chako.\n\n"
            ."Anza kwa kuingia, kuongeza bidhaa au huduma zako na kurekodi shughuli za biashara: https://www.stockflow.world\n"
            ."Unahitaji kuonyeshwa namna ya kutumia mfumo? Wasiliana nasi: 0622080947 / 0746118221. Tuko tayari kukusaidia kuanza. StockFlow - biashara yako, taarifa zako, udhibiti wako.";
    }

    private static function businessFeatures(): string
    {
        return 'Kwa StockFlow unaweza kurekodi mauzo na kutoa risiti au ankara, kufuatilia stoo na manunuzi, kusimamia matumizi na madeni, kuona ripoti za faida, na kusimamia wafanyakazi na matawi ya biashara.';
    }

    private static function name(string $name): string
    {
        $name = mb_substr(trim(preg_replace('/\s+/', ' ', $name)), 0, 40);

        return $name === '' ? '' : ' '.$name;
    }
}
