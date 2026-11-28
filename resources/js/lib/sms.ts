/**
 * How many SMS segments a text takes, matching CountSmsSegments on the server: GSM-7 text fits
 * 160 characters in one segment (153 when split), with ^{}\[~]|€ counting twice; any other
 * character (₵, emoji) switches to UCS-2, 70 code units in one segment (67 when split).
 */
const GSM_BASIC =
    '@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !"#¤%&\'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà';
const GSM_EXTENSION = '^{}\\[~]|€\f';

export type SmsLength = {
    encoding: 'gsm' | 'ucs2';
    units: number;
    segments: number;
};

export function smsLength(text: string): SmsLength {
    let septets = 0;
    let isGsm = true;

    for (const character of Array.from(text)) {
        if (GSM_BASIC.includes(character)) {
            septets += 1;
        } else if (GSM_EXTENSION.includes(character)) {
            septets += 2;
        } else {
            isGsm = false;
            break;
        }
    }

    if (isGsm) {
        return {
            encoding: 'gsm',
            units: septets,
            segments: septets <= 160 ? 1 : Math.ceil(septets / 153),
        };
    }

    const units = text.length;

    return {
        encoding: 'ucs2',
        units,
        segments: units <= 70 ? 1 : Math.ceil(units / 67),
    };
}
