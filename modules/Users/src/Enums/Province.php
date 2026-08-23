<?php

declare(strict_types=1);

namespace Modules\Users\Enums;

use Modules\Core\Enums\Country;

/**
 * Every Canadian province/territory and US state/DC, as one flat backed
 * enum — the two-letter codes never collide between the two countries
 * (verified: no CA province code matches a US state code), so one enum
 * works cleanly rather than two. Lives here, not in Core, alongside
 * Modules\Core\Enums\Country: Core can't depend on a business module's
 * enum, so the country/province pairing's *list* has to live on the
 * business-module side, with Country itself staying minimal.
 */
enum Province: string
{
    // Canada
    case Alberta = 'AB';
    case BritishColumbia = 'BC';
    case Manitoba = 'MB';
    case NewBrunswick = 'NB';
    case NewfoundlandAndLabrador = 'NL';
    case NovaScotia = 'NS';
    case NorthwestTerritories = 'NT';
    case Nunavut = 'NU';
    case Ontario = 'ON';
    case PrinceEdwardIsland = 'PE';
    case Quebec = 'QC';
    case Saskatchewan = 'SK';
    case Yukon = 'YT';

    // United States
    case Alabama = 'AL';
    case Alaska = 'AK';
    case Arizona = 'AZ';
    case Arkansas = 'AR';
    case California = 'CA';
    case Colorado = 'CO';
    case Connecticut = 'CT';
    case Delaware = 'DE';
    case Florida = 'FL';
    case Georgia = 'GA';
    case Hawaii = 'HI';
    case Idaho = 'ID';
    case Illinois = 'IL';
    case Indiana = 'IN';
    case Iowa = 'IA';
    case Kansas = 'KS';
    case Kentucky = 'KY';
    case Louisiana = 'LA';
    case Maine = 'ME';
    case Maryland = 'MD';
    case Massachusetts = 'MA';
    case Michigan = 'MI';
    case Minnesota = 'MN';
    case Mississippi = 'MS';
    case Missouri = 'MO';
    case Montana = 'MT';
    case Nebraska = 'NE';
    case Nevada = 'NV';
    case NewHampshire = 'NH';
    case NewJersey = 'NJ';
    case NewMexico = 'NM';
    case NewYork = 'NY';
    case NorthCarolina = 'NC';
    case NorthDakota = 'ND';
    case Ohio = 'OH';
    case Oklahoma = 'OK';
    case Oregon = 'OR';
    case Pennsylvania = 'PA';
    case RhodeIsland = 'RI';
    case SouthCarolina = 'SC';
    case SouthDakota = 'SD';
    case Tennessee = 'TN';
    case Texas = 'TX';
    case Utah = 'UT';
    case Vermont = 'VT';
    case Virginia = 'VA';
    case Washington = 'WA';
    case WestVirginia = 'WV';
    case Wisconsin = 'WI';
    case Wyoming = 'WY';
    case DistrictOfColumbia = 'DC';

    public function country(): Country
    {
        return match ($this) {
            self::Alberta, self::BritishColumbia, self::Manitoba, self::NewBrunswick,
            self::NewfoundlandAndLabrador, self::NovaScotia, self::NorthwestTerritories,
            self::Nunavut, self::Ontario, self::PrinceEdwardIsland, self::Quebec,
            self::Saskatchewan, self::Yukon => Country::Canada,
            default => Country::UnitedStates,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Alberta => 'Alberta',
            self::BritishColumbia => 'British Columbia',
            self::Manitoba => 'Manitoba',
            self::NewBrunswick => 'New Brunswick',
            self::NewfoundlandAndLabrador => 'Newfoundland and Labrador',
            self::NovaScotia => 'Nova Scotia',
            self::NorthwestTerritories => 'Northwest Territories',
            self::Nunavut => 'Nunavut',
            self::Ontario => 'Ontario',
            self::PrinceEdwardIsland => 'Prince Edward Island',
            self::Quebec => 'Quebec',
            self::Saskatchewan => 'Saskatchewan',
            self::Yukon => 'Yukon',
            self::Alabama => 'Alabama',
            self::Alaska => 'Alaska',
            self::Arizona => 'Arizona',
            self::Arkansas => 'Arkansas',
            self::California => 'California',
            self::Colorado => 'Colorado',
            self::Connecticut => 'Connecticut',
            self::Delaware => 'Delaware',
            self::Florida => 'Florida',
            self::Georgia => 'Georgia',
            self::Hawaii => 'Hawaii',
            self::Idaho => 'Idaho',
            self::Illinois => 'Illinois',
            self::Indiana => 'Indiana',
            self::Iowa => 'Iowa',
            self::Kansas => 'Kansas',
            self::Kentucky => 'Kentucky',
            self::Louisiana => 'Louisiana',
            self::Maine => 'Maine',
            self::Maryland => 'Maryland',
            self::Massachusetts => 'Massachusetts',
            self::Michigan => 'Michigan',
            self::Minnesota => 'Minnesota',
            self::Mississippi => 'Mississippi',
            self::Missouri => 'Missouri',
            self::Montana => 'Montana',
            self::Nebraska => 'Nebraska',
            self::Nevada => 'Nevada',
            self::NewHampshire => 'New Hampshire',
            self::NewJersey => 'New Jersey',
            self::NewMexico => 'New Mexico',
            self::NewYork => 'New York',
            self::NorthCarolina => 'North Carolina',
            self::NorthDakota => 'North Dakota',
            self::Ohio => 'Ohio',
            self::Oklahoma => 'Oklahoma',
            self::Oregon => 'Oregon',
            self::Pennsylvania => 'Pennsylvania',
            self::RhodeIsland => 'Rhode Island',
            self::SouthCarolina => 'South Carolina',
            self::SouthDakota => 'South Dakota',
            self::Tennessee => 'Tennessee',
            self::Texas => 'Texas',
            self::Utah => 'Utah',
            self::Vermont => 'Vermont',
            self::Virginia => 'Virginia',
            self::Washington => 'Washington',
            self::WestVirginia => 'West Virginia',
            self::Wisconsin => 'Wisconsin',
            self::Wyoming => 'Wyoming',
            self::DistrictOfColumbia => 'District of Columbia',
        };
    }

    /**
     * @return array<int, self>
     */
    public static function forCountry(Country $country): array
    {
        return array_values(array_filter(
            self::cases(),
            static fn (self $province): bool => $province->country() === $country,
        ));
    }

    public static function isValidForCountry(string $code, Country $country): bool
    {
        $province = self::tryFrom(strtoupper($code));

        return $province !== null && $province->country() === $country;
    }
}
