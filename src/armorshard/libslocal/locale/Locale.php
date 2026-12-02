<?php

declare(strict_types=1);

namespace armorshard\libslocal\locale;

/**
 * Locales supported by Minecraft Bedrock. Taken from
 * {@link https://github.com/Mojang/bedrock-samples/blob/main/resource_pack/texts/language_names.json}
 *
 * @mago-expect lint:too-many-enum-cases
 */
enum Locale: string {
    case en_US = 'en_US';
    case en_GB = 'en_GB';
    case de_DE = 'de_DE';
    case es_ES = 'es_ES';
    case es_MX = 'es_MX';
    case fr_FR = 'fr_FR';
    case fr_CA = 'fr_CA';
    case it_IT = 'it_IT';
    case ja_JP = 'ja_JP';
    case ko_KR = 'ko_KR';
    case pt_BR = 'pt_BR';
    case pt_PT = 'pt_PT';
    case ru_RU = 'ru_RU';
    case zh_CN = 'zh_CN';
    case zh_TW = 'zh_TW';
    case nl_NL = 'nl_NL';
    case bg_BG = 'bg_BG';
    case cs_CZ = 'cs_CZ';
    case da_DK = 'da_DK';
    case el_GR = 'el_GR';
    case fi_FI = 'fi_FI';
    case hu_HU = 'hu_HU';
    case id_ID = 'id_ID';
    case nb_NO = 'nb_NO';
    case pl_PL = 'pl_PL';
    case sk_SK = 'sk_SK';
    case sv_SE = 'sv_SE';
    case tr_TR = 'tr_TR';
    case uk_UA = 'uk_UA';
}
