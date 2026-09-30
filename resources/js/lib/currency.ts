/**
 * Default currency per ISO 3166-1 alpha-2 country: all of Africa, plus the countries
 * merchants most often trade with. Anything else leaves the currency for the admin to set.
 */
const currencyByCountry: Record<string, string> = {
    // West Africa
    GH: 'GHS',
    NG: 'NGN',
    SL: 'SLE',
    LR: 'LRD',
    GM: 'GMD',
    GN: 'GNF',
    CV: 'CVE',
    MR: 'MRU',
    // West African CFA franc
    BJ: 'XOF',
    BF: 'XOF',
    CI: 'XOF',
    GW: 'XOF',
    ML: 'XOF',
    NE: 'XOF',
    SN: 'XOF',
    TG: 'XOF',
    // Central African CFA franc
    CM: 'XAF',
    CF: 'XAF',
    TD: 'XAF',
    CG: 'XAF',
    GQ: 'XAF',
    GA: 'XAF',
    // Rest of Africa
    CD: 'CDF',
    ST: 'STN',
    AO: 'AOA',
    KE: 'KES',
    UG: 'UGX',
    TZ: 'TZS',
    RW: 'RWF',
    BI: 'BIF',
    ET: 'ETB',
    ER: 'ERN',
    DJ: 'DJF',
    SO: 'SOS',
    SS: 'SSP',
    SD: 'SDG',
    EG: 'EGP',
    LY: 'LYD',
    TN: 'TND',
    DZ: 'DZD',
    MA: 'MAD',
    ZA: 'ZAR',
    NA: 'NAD',
    BW: 'BWP',
    LS: 'LSL',
    SZ: 'SZL',
    ZW: 'ZWG',
    ZM: 'ZMW',
    MW: 'MWK',
    MZ: 'MZN',
    MG: 'MGA',
    MU: 'MUR',
    SC: 'SCR',
    KM: 'KMF',
    // Frequent trading partners
    US: 'USD',
    GB: 'GBP',
    CA: 'CAD',
    CN: 'CNY',
    IN: 'INR',
    AE: 'AED',
    TR: 'TRY',
    JP: 'JPY',
    AU: 'AUD',
    CH: 'CHF',
    // Eurozone
    AT: 'EUR',
    BE: 'EUR',
    CY: 'EUR',
    DE: 'EUR',
    EE: 'EUR',
    ES: 'EUR',
    FI: 'EUR',
    FR: 'EUR',
    GR: 'EUR',
    HR: 'EUR',
    IE: 'EUR',
    IT: 'EUR',
    LT: 'EUR',
    LU: 'EUR',
    LV: 'EUR',
    MT: 'EUR',
    NL: 'EUR',
    PT: 'EUR',
    SI: 'EUR',
    SK: 'EUR',
};

/**
 * Suggests the default ISO 4217 currency for an ISO 3166-1 alpha-2 country code.
 * Returning null leaves the currently selected currency untouched.
 */
export function currencyForCountry(countryCode: string): string | null {
    return currencyByCountry[countryCode.trim().toUpperCase()] ?? null;
}
