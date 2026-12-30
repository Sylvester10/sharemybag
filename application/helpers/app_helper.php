<?php
defined('BASEPATH') or exit('No direct script access allowed');


function check_javascript_enabled()
{
	$CI = &get_instance(); //get instance of code igniter super object so helpers can be accessed outside of object context
?>
	<!-- No JavaScript -->
	<noscript>
		<?php
		//check current page to ensure redirect doesn't apply to the no_js page
		$current_method = $CI->router->fetch_method();
		if ($current_method != 'no_js') { ?>
			<meta http-equiv="refresh" content="0; url=<?php echo base_url('no_js'); ?>" />
		<?php } ?>
	</noscript>
<?php
}


function countries()
{
	$countries = array(
		/* 'Afghanistan',
							 'Albania',
							 'Algeria',
							 'Andorra',
							 'Angola',
							 'Antigua and Barbuda',
							 'Argentina',
							 'Armenia',
							 'Aruba',
							 'Australia',
							 'Austria',
							 'Azerbaijan',
							 'Bahamas',
							 'The Bahrain',
							 'Bangladesh',
							 'Barbados',
							 'Belarus',
							 'Belgium',
							 'Belize',
							 'Benin',
							 'Bhutan',
							 'Bolivia',
							 'Bosnia and Herzegovina',
							 'Botswana',
							 'Brazil',
							 'Brunei',
							 'Bulgaria',
							 'Burkina Faso',
							 'Burma',
							 'Burundi',
							 'Cambodia',
							 'Cameroon',*/
		'Canada',
		/*'Cape Verde',
							 'Central African Republic',
							 'Chad',
							 'Chile',
							 'China',
							 'Colombia',
							 'Comoros',
							 'Congo',
							 'Democratic Republic of the Congo',
							 'Costa Rica',
							 'Cote d Ivoire',
							 'Croatia',
							 'Cuba',
							 'Curacao',
							 'Cyprus',
							 'Czechia',
							 'Denmark',
							 'Djibouti',
							 'Dominica',
							 'Dominican Republic',
							 'East Timor (see Timor-Leste)',
							 'Ecuador',
							 'Egypt',
							 'El Salvador',
							 'Equatorial Guinea',
							 'Eritrea',
							 'Estonia',
							 'Ethiopia',
							 'Fiji',
							 'Finland',
							 'France',
							 'Gabon',
							 'Gambia',
							 'Georgia',
							 'Germany',
							 'Ghana',
							 'Greece',
							 'Grenada',
							 'Guatemala',
							 'Guinea',
							 'Guinea-Bissau',
							 'Guyana',
							 'Haiti',
							 'Holy See',
							 'Honduras',
							 'Hong Kong',
							 'Hungary',
							 'Iceland',
							 'India',
							 'Indonesia',
							 'Iran',
							 'Iraq',
							 'Ireland',
							 'Israel',
							 'Italy',
							 'Jamaica',
							 'Japan',
							 'Jordan',
							 'Kazakhstan',
							 'Kenya',
							 'Kiribati',
							 'Korea, North',
							 'Korea, South',
							 'Kosovo',
							 'Kuwait',
							 'Kyrgyzstan',
							 'Laos',
							 'Latvia',
							 'Lebanon',
							 'Lesotho',
							 'Liberia',
							 'Libya',
							 'Liechtenstein',
							 'Lithuania',
							 'Luxembourg',
							 'Macau',
							 'Macedonia',
							 'Madagascar',
							 'Malawi',
							 'Malaysia',
							 'Maldives',
							 'Mali',
							 'Malta',
							 'Marshall Islands',
							 'Mauritania',
							 'Mauritius',
							 'Mexico',
							 'Micronesia',
							 'Moldova',
							 'Monaco',
							 'Mongolia',
							 'Montenegro',
							 'Morocco',
							 'Mozambique',
							 'Namibia',
							 'Nauru',
							 'Nepal',
							 'Netherlands',
							 'New Zealand',
							 'Nicaragua',
							 'Niger',*/
		'Nigeria',
		/*'North Korea',*/
		'Norway',
		/*'Oman',
							 'Pakistan',
							 'Palau',
							 'Palestinian Territories',
							 'Panama',
							 'Papua New Guinea',
							 'Paraguay',
							 'Peru',
							 'Philippines',
							 'Poland',
							 'Portugal',
							 'Qatar',
							 'Romania',
							 'Russia',
							 'Rwanda',
							 'Saint Kitts and Nevis',
							 'Saint Lucia',
							 'Saint Vincent and the Grenadines',
							 'Samoa',
							 'San Marino',
							 'Sao Tome and Principe',
							 'Saudi Arabia',
							 'Senegal',
							 'Serbia',
							 'Seychelles',
							 'Sierra Leone',
							 'Singapore',
							 'Sint Maarten',
							 'Slovakia',
							 'Slovenia',
							 'Solomon Islands',
							 'Somalia',
							 'South Africa',
							 'South Korea',
							 'South Sudan',
							 'Spain',
							 'Sri Lanka',
							 'Sudan',
							 'Suriname',
							 'Swaziland',
							 'Sweden',
							 'Switzerland',
							 'Syria',
							 'Taiwan',
							 'Tajikistan',
							 'Tanzania',
							 'Thailand',
							 'Timor-Leste',
							 'Togo',
							 'Tonga',
							 'Trinidad and Tobago',
							 'Tunisia',
							 'Turkey',
							 'Turkmenistan',
							 'Tuvalu',
							 'Uganda',
							 'Ukraine',
							 'United Arab Emirates',*/
		'United Kingdom',
		/*'United States of America (USA)',
							 'Uruguay',
							 'Uzbekistan',
							 'Vanuatu',
							 'Venezuela',
							 'Vietnam',
							 'Yemen',
							 'Zambia',
							 'Zimbabwe',*/

	);
	return $countries;
}

function airlines()
{
	$airlines = array(
		'Air Canada',        // Nigeria-Canada
		'Air France',        // Connects Nigeria-Canada/UK
		'Air Peace',         // Nigeria-UK
		'British Airways',   // Nigeria-Canada/UK
		'EgyptAir',          // Nigeria-UK
		'Emirates',          // Connects Nigeria-Canada
		'Ethiopian Airlines', // Nigeria-Canada/UK
		'Kenya Airways',     // Nigeria-Canada/UK
		'KLM',               // Nigeria-Canada/UK
		'Lufthansa',         // Nigeria-UK
		'Qatar Airways',     // Nigeria-Canada/UK
		'Royal Air Maroc',   // Nigeria-Canada/UK
		'RwandAir',          // Nigeria-UK
		'Turkish Airlines',  // Nigeria-UK
		'United Airlines',   // Nigeria-Canada
		'Virgin Atlantic',   // Nigeria-Canada/UK
	);
	return $airlines;
}

// Saved value => what customers read.
function flight_types()
{
	return array('Direct' => 'Direct flight', 'Transit' => 'Transit');
}

function datatable_search_value()
{
	if (!isset($_POST['search']) || !is_array($_POST['search'])) {
		return '';
	}

	$value = $_POST['search']['value'] ?? '';
	return is_string($value) ? trim($value) : '';
}


function kilogram()
{
	$weights = array();
	for ($i = 1; $i <= 100; $i++) {
		$weights[] = $i;
	}
	return $weights;
}




function currency_codes()
{
	$currencies = array(
		'Albania Lek' => '76',
		'Afghanistan Afghani' => '1547',
		'Argentina Peso' => '36',
		'Aruba Guilder' => '402',
		'Australia Dollar' => '36',
		'Azerbaijan New Manat' => '1084',
		'Bahamas Dollar' => '36',
		'Barbados Dollar' => '36',
		'Belarus Ruble' => '66',
		'Belize Dollar' => '66',
		'Bermuda Dollar' => '36',
		'Bolivia Bolíviano' => '36',
		'Bosnia & Herzegovina Convertible Marka' => '75',
		'Botswana Pula' => '80',
		'Bulgaria Lev' => '1083',
		'Brazil Real' => '82',
		'Brunei Darussalam Dollar' => '36',
		'Cambodia Riel' => '6107',
		'Canada Dollar' => '36',
		'Cayman Islands Dollar' => '36',
		'Chile Peso' => '36',
		'China Yuan Renminbi' => '165',
		'Colombia Peso' => '36',
		'Costa Rica Colon' => '8353',
		'Croatia Kuna' => '107',
		'Cuba Peso' => '8369',
		'Czech Republic Koruna' => '75',
		'Denmark Krone' => '107',
		'Dominican Republic Peso' => '82',
		'East Caribbean Dollar' => '36',
		'Egypt Pound' => '163',
		'El Salvador Colon' => '36',
		'Euro Member Countries' => '8364',
		'Falkland Islands (Malvinas) Pound' => '163',
		'Fiji Dollar' => '36',
		'Ghana Cedi' => '162',
		'Gibraltar Pound' => '163',
		'Guatemala Quetzal' => '81',
		'Guernsey Pound' => '163',
		'Guyana Dollar' => '36',
		'Honduras Lempira' => '76',
		'Hong Kong Dollar' => '36',
		'Hungary Forint' => '70',
		'Iceland Krona' => '107',
		'India Rupee' => '8377',
		'Indonesia Rupiah' => '82',
		'Iran Rial' => '65020',
		'Isle of Man Pound' => '163',
		'Israel Shekel' => '8362',
		'Jamaica Dollar' => '74',
		'Japan Yen' => '165',
		'Jersey Pound' => '163',
		'Kazakhstan Tenge' => '1083',
		'Korea (North) Won' => '8361',
		'Korea (South) Won' => '8361',
		'Kyrgyzstan Som' => '1083',
		'Laos Kip' => '8365',
		'Lebanon Pound' => '163',
		'Liberia Dollar' => '36',
		'Macedonia Denar' => '1076',
		'Malaysia Ringgit' => '82',
		'Mauritius Rupee' => '8360',
		'Mexico Peso' => '36',
		'Mongolia Tughrik' => '8366',
		'Mozambique Metical' => '77',
		'Namibia Dollar' => '36',
		'Nepal Rupee' => '8360',
		'Netherlands Antilles Guilder' => '402',
		'New Zealand Dollar' => '36',
		'Nicaragua Cordoba' => '67',
		'Nigeria Naira' => '8358',
		'Korea (North) Won' => '8361',
		'Norway Krone' => '107',
		'Oman Rial' => '65020',
		'Pakistan Rupee' => '8360',
		'Panama Balboa' => '66',
		'Paraguay Guarani' => '71',
		'Peru Sol' => '83',
		'Philippines Peso' => '8369',
		'Poland Zloty' => '122',
		'Qatar Riyal' => '65020',
		'Romania New Leu' => '108',
		'Russia Ruble' => '1088',
		'Saint Helena Pound' => '163',
		'Saudi Arabia Riyal' => '65020',
		'Serbia Dinar' => '1044',
		'Seychelles Rupee' => '8360',
		'Singapore Dollar' => '36',
		'Solomon Islands Dollar' => '36',
		'Somalia Shilling' => '83',
		'South Africa Rand' => '82',
		'Korea (South) Won' => '8361',
		'Sri Lanka Rupee' => '8360',
		'Sweden Krona' => '107',
		'Switzerland Franc' => '67',
		'Suriname Dollar' => '36',
		'Syria Pound' => '163',
		'Taiwan New Dollar' => '78',
		'Thailand Baht' => '3647',
		'Trinidad and Tobago Dollar' => '84',
		'Turkey Lira' => '8378',
		'Tuvalu Dollar' => '36',
		'Ukraine Hryvnia' => '8372',
		'United Kingdom Pound' => '163',
		'United States Dollar' => '36',
		'Uruguay Peso' => '36',
		'Uzbekistan Som' => '1083',
		'Venezuela Bolivar' => '66',
		'Viet Nam Dong' => '8363',
		'Yemen Rial' => '65020',
		'Zimbabwe Dollar' => '90',
	);
	return $currencies;
}


function get_currency_symbol($currency_code)
{
	$currency_symbol = '&#' . $currency_code . ';';
	return $currency_symbol;
}


function ng_cities()
{
	$states = array(
		'Abuja',
		'Abia',
		'Adamawa',
		'Akwa Ibom',
		'Anambra',
		'Bauchi',
		'Bayelsa',
		'Benue',
		'Borno',
		'Cross River',
		'Delta',
		'Ebonyi',
		'Edo',
		'Ekiti',
		'Enugu',
		'Gombe',
		'Imo',
		'Jigawa',
		'Kaduna',
		'Kano',
		'Katsina',
		'Kebbi',
		'Kogi',
		'Kwara',
		'Lagos',
		'Nasarawa',
		'Niger',
		'Ogun',
		'Ondo',
		'Osun',
		'Oyo',
		'Plateau',
		'Rivers',
		'Sokoto',
		'Taraba',
		'Yobe',
		'Zamfara',
	);
	return $states;
}


function uk_cities()
{
	$cities = array(
		'Bath',
		'Birmingham',
		'Bradford',
		'Brighton',
		'Bristol',
		'Cambridge',
		'Canterbury',
		'Cardiff',
		'Carlisle',
		'Chelmsford',
		'Chester',
		'Chichester',
		'Coventry',
		'Cumbria',
		'Derby',
		'Durham',
		'Edinburgh',
		'Essex',
		'Exeter',
		'Glasgow',
		'Gloucester',
		'Greater London',
		'Hayes',
		'Hatfield',
		'Hereford',
		'Kingston upon Hull',
		'Lancaster',
		'Leeds',
		'Leicester',
		'Lichfield',
		'Lincoln',
		'Liverpool',
		'London',
		'Luton',
		'Manchester',
		'Middlesbrough',
		'Newcastle upon Tyne',
		'Northampton',
		'Norwich',
		'Nottingham',
		'Oxford',
		'Peterborough',
		'Plymouth',
		'Portsmouth',
		'Preston',
		'Ripon',
		'Salford',
		'Salisbury',
		'Sheffield',
		'Southampton',
		'St Albans',
		'Stoke-on-Trent',
		'Sunderland',
		'Surrey',
		'Sussex',
		'Truro',
		'Wakefield',
		'Wales',
		'Wells',
		'Westminster',
		'Winchester',
		'Wolverhampton',
		'Worcester',
		'York'
	);
	return $cities;
}


function ca_cities()
{
	$cities = array(
		'Brampton',
		'Calgary',
		'Cornwall',
		'Edmonton',
		'Fredericton',
		'Gatineau',
		'Halifax',
		'Hamilton',
		'Kelowna',
		'Kitchener',
		'Laval',
		'London',
		'Markham',
		'Mississauga',
		'Montreal',
		'Ontario',
		'Ottawa',
		'Québec City',
		'Regina',
		'Saskatoon',
		'St. John\'s',
		'Surrey',
		'Thunder Bay',
		'Toronto',
		'Vancouver',
		'Vaughan',
		'Victoria',
		'Windsor',
		'Winnipeg'
	);
	return $cities;
}



function dialing_codes()
{
	$codes = array(
		'Afghanistan' => '+93',
		'Albania' => '+355',
		'Algeria' => '+213',
		'Andorra' => '+376',
		'Angola' => '+244',
		'Antigua and Barbuda' => '+1-268',
		'Argentina' => '+54',
		'Armenia' => '+374',
		'Australia' => '+61',
		'Austria' => '+43',
		'Azerbaijan' => '+994',
		'Bahamas' => '+1-242',
		'Bahrain' => '+973',
		'Bangladesh' => '+880',
		'Barbados' => '+1-246',
		'Belarus' => '+375',
		'Belgium' => '+32',
		'Belize' => '+501',
		'Benin' => '+229',
		'Bhutan' => '+975',
		'Bolivia' => '+591',
		'Bosnia and Herzegovina' => '+387',
		'Botswana' => '+267',
		'Brazil' => '+55',
		'Brunei' => '+673',
		'Bulgaria' => '+359',
		'Burkina Faso' => '+226',
		'Burundi' => '+257',
		'Cabo Verde' => '+238',
		'Cambodia' => '+855',
		'Cameroon' => '+237',
		'Canada' => '+1',
		'Central African Republic' => '+236',
		'Chad' => '+235',
		'Chile' => '+56',
		'China' => '+86',
		'Colombia' => '+57',
		'Comoros' => '+269',
		'Congo (Congo-Brazzaville)' => '+242',
		'Congo, Democratic Republic of the (Congo-Kinshasa)' => '+243',
		'Costa Rica' => '+506',
		'Croatia' => '+385',
		'Cuba' => '+53',
		'Cyprus' => '+357',
		'Czechia (Czech Republic)' => '+420',
		'Denmark' => '+45',
		'Djibouti' => '+253',
		'Dominica' => '+1-767',
		'Dominican Republic' => '+1-809',
		'Ecuador' => '+593',
		'Egypt' => '+20',
		'El Salvador' => '+503',
		'Equatorial Guinea' => '+240',
		'Eritrea' => '+291',
		'Estonia' => '+372',
		'Eswatini (fmr. "Swaziland")' => '+268',
		'Ethiopia' => '+251',
		'Fiji' => '+679',
		'Finland' => '+358',
		'France' => '+33',
		'Gabon' => '+241',
		'Gambia' => '+220',
		'Georgia' => '+995',
		'Germany' => '+49',
		'Ghana' => '+233',
		'Greece' => '+30',
		'Grenada' => '+1-473',
		'Guatemala' => '+502',
		'Guinea' => '+224',
		'Guinea-Bissau' => '+245',
		'Guyana' => '+592',
		'Haiti' => '+509',
		'Honduras' => '+504',
		'Hungary' => '+36',
		'Iceland' => '+354',
		'India' => '+91',
		'Indonesia' => '+62',
		'Iran' => '+98',
		'Iraq' => '+964',
		'Ireland' => '+353',
		'Israel' => '+972',
		'Italy' => '+39',
		'Jamaica' => '+1-876',
		'Japan' => '+81',
		'Jersey' => '+44-1534',
		'Jordan' => '+962',
		'Kazakhstan' => '+7',
		'Kenya' => '+254',
		'Kiribati' => '+686',
		'Kuwait' => '+965',
		'Kyrgyzstan' => '+996',
		'Laos' => '+856',
		'Latvia' => '+371',
		'Lebanon' => '+961',
		'Lesotho' => '+266',
		'Liberia' => '+231',
		'Libya' => '+218',
		'Liechtenstein' => '+423',
		'Lithuania' => '+370',
		'Luxembourg' => '+352',
		'Madagascar' => '+261',
		'Malawi' => '+265',
		'Malaysia' => '+60',
		'Maldives' => '+960',
		'Mali' => '+223',
		'Malta' => '+356',
		'Marshall Islands' => '+692',
		'Mauritania' => '+222',
		'Mauritius' => '+230',
		'Mexico' => '+52',
		'Micronesia' => '+691',
		'Moldova' => '+373',
		'Monaco' => '+377',
		'Mongolia' => '+976',
		'Montenegro' => '+382',
		'Morocco' => '+212',
		'Mozambique' => '+258',
		'Myanmar (formerly Burma)' => '+95',
		'Namibia' => '+264',
		'Nauru' => '+674',
		'Nepal' => '+977',
		'Netherlands' => '+31',
		'New Zealand' => '+64',
		'Nicaragua' => '+505',
		'Niger' => '+227',
		'Nigeria' => '+234',
		'North Korea' => '+850',
		'North Macedonia (formerly Macedonia)' => '+389',
		'Norway' => '+47',
		'Oman' => '+968',
		'Pakistan' => '+92',
		'Palau' => '+680',
		'Palestine State' => '+970',
		'Panama' => '+507',
		'Papua New Guinea' => '+675',
		'Paraguay' => '+595',
		'Peru' => '+51',
		'Philippines' => '+63',
		'Poland' => '+48',
		'Portugal' => '+351',
		'Qatar' => '+974',
		'Romania' => '+40',
		'Russia' => '+7',
		'Rwanda' => '+250',
		'Saint Kitts and Nevis' => '+1-869',
		'Saint Lucia' => '+1-758',
		'Saint Vincent and the Grenadines' => '+1-784',
		'Samoa' => '+685',
		'San Marino' => '+378',
		'Sao Tome and Principe' => '+239',
		'Saudi Arabia' => '+966',
		'Senegal' => '+221',
		'Serbia' => '+381',
		'Seychelles' => '+248',
		'Sierra Leone' => '+232',
		'Singapore' => '+65',
		'Slovakia' => '+421',
		'Slovenia' => '+386',
		'Solomon Islands' => '+677',
		'Somalia' => '+252',
		'South Africa' => '+27',
		'South Korea' => '+82',
		'South Sudan' => '+211',
		'Spain' => '+34',
		'Sri Lanka' => '+94',
		'Sudan' => '+249',
		'Suriname' => '+597',
		'Sweden' => '+46',
		'Switzerland' => '+41',
		'Syria' => '+963',
		'Taiwan' => '+886',
		'Tajikistan' => '+992',
		'Tanzania' => '+255',
		'Thailand' => '+66',
		'Togo' => '+228',
		'Tonga' => '+676',
		'Trinidad and Tobago' => '+1-868',
		'Tunisia' => '+216',
		'Turkey' => '+90',
		'Turkmenistan' => '+993',
		'Tuvalu' => '+688',
		'Uganda' => '+256',
		'Ukraine' => '+380',
		'United Arab Emirates' => '+971',
		'United Kingdom' => '+44',
		'United States' => '+1',
		'Uruguay' => '+598',
		'Uzbekistan' => '+998',
		'Vanuatu' => '+678',
		'Vatican City' => '+379',
		'Venezuela' => '+58',
		'Vietnam' => '+84',
		'Yemen' => '+967',
		'Zambia' => '+260',
		'Zimbabwe' => '+263',
	);
	return $codes;
}


function country_codes()
{
	$country_codes = array(
		'Afghanistan' => ['code' => '+93', 'flag' => 'cf-af'],
		'Albania' => ['code' => '+355', 'flag' => 'cf-al'],
		'Algeria' => ['code' => '+213', 'flag' => 'cf-dz'],
		'Andorra' => ['code' => '+376', 'flag' => 'cf-ad'],
		'Angola' => ['code' => '+244', 'flag' => 'cf-ao'],
		'Antigua and Barbuda' => ['code' => '+1-268', 'flag' => 'cf-ag'],
		'Argentina' => ['code' => '+54', 'flag' => 'cf-ar'],
		'Armenia' => ['code' => '+374', 'flag' => 'cf-am'],
		'Australia' => ['code' => '+61', 'flag' => 'cf-au'],
		'Austria' => ['code' => '+43', 'flag' => 'cf-at'],
		'Azerbaijan' => ['code' => '+994', 'flag' => 'cf-az'],
		'Bahamas' => ['code' => '+1-242', 'flag' => 'cf-bs'],
		'Bahrain' => ['code' => '+973', 'flag' => 'cf-bh'],
		'Bangladesh' => ['code' => '+880', 'flag' => 'cf-bd'],
		'Barbados' => ['code' => '+1-246', 'flag' => 'cf-bb'],
		'Belarus' => ['code' => '+375', 'flag' => 'cf-by'],
		'Belgium' => ['code' => '+32', 'flag' => 'cf-be'],
		'Belize' => ['code' => '+501', 'flag' => 'cf-bz'],
		'Benin' => ['code' => '+229', 'flag' => 'cf-bj'],
		'Bhutan' => ['code' => '+975', 'flag' => 'cf-bt'],
		'Bolivia' => ['code' => '+591', 'flag' => 'cf-bo'],
		'Bosnia and Herzegovina' => ['code' => '+387', 'flag' => 'cf-ba'],
		'Botswana' => ['code' => '+267', 'flag' => 'cf-bw'],
		'Brazil' => ['code' => '+55', 'flag' => 'cf-br'],
		'Brunei' => ['code' => '+673', 'flag' => 'cf-bn'],
		'Bulgaria' => ['code' => '+359', 'flag' => 'cf-bg'],
		'Burkina Faso' => ['code' => '+226', 'flag' => 'cf-bf'],
		'Burundi' => ['code' => '+257', 'flag' => 'cf-bi'],
		'Cabo Verde' => ['code' => '+238', 'flag' => 'cf-cv'],
		'Cambodia' => ['code' => '+855', 'flag' => 'cf-kh'],
		'Cameroon' => ['code' => '+237', 'flag' => 'cf-cm'],
		'Canada' => ['code' => '+1', 'flag' => 'cf-ca'],
		'Central African Republic' => ['code' => '+236', 'flag' => 'cf-cf'],
		'Chad' => ['code' => '+235', 'flag' => 'cf-td'],
		'Chile' => ['code' => '+56', 'flag' => 'cf-cl'],
		'China' => ['code' => '+86', 'flag' => 'cf-cn'],
		'Colombia' => ['code' => '+57', 'flag' => 'cf-co'],
		'Comoros' => ['code' => '+269', 'flag' => 'cf-km'],
		'Congo Brazzaville' => ['code' => '+242', 'flag' => 'cf-cg'],
		'Costa Rica' => ['code' => '+506', 'flag' => 'cf-cr'],
		'Croatia' => ['code' => '+385', 'flag' => 'cf-hr'],
		'Cuba' => ['code' => '+53', 'flag' => 'cf-cu'],
		'Cyprus' => ['code' => '+357', 'flag' => 'cf-cy'],
		'Czech Republic' => ['code' => '+420', 'flag' => 'cf-cz'],
		'Democratic Republic of the Congo' => ['code' => '+243', 'flag' => 'cf-cd'],
		'Denmark' => ['code' => '+45', 'flag' => 'cf-dk'],
		'Djibouti' => ['code' => '+253', 'flag' => 'cf-dj'],
		'Dominica' => ['code' => '+1-767', 'flag' => 'cf-dm'],
		'Dominican Republic' => ['code' => '+1-809', 'flag' => 'cf-do'],
		'Ecuador' => ['code' => '+593', 'flag' => 'cf-ec'],
		'Egypt' => ['code' => '+20', 'flag' => 'cf-eg'],
		'El Salvador' => ['code' => '+503', 'flag' => 'cf-sv'],
		'Equatorial Guinea' => ['code' => '+240', 'flag' => 'cf-gq'],
		'Eritrea' => ['code' => '+291', 'flag' => 'cf-er'],
		'Estonia' => ['code' => '+372', 'flag' => 'cf-ee'],
		'Swaziland' => ['code' => '+268', 'flag' => 'cf-sz'],
		'Ethiopia' => ['code' => '+251', 'flag' => 'cf-et'],
		'Fiji' => ['code' => '+679', 'flag' => 'cf-fj'],
		'Finland' => ['code' => '+358', 'flag' => 'cf-fi'],
		'France' => ['code' => '+33', 'flag' => 'cf-fr'],
		'Gabon' => ['code' => '+241', 'flag' => 'cf-ga'],
		'Gambia' => ['code' => '+220', 'flag' => 'cf-gm'],
		'Georgia' => ['code' => '+995', 'flag' => 'cf-ge'],
		'Germany' => ['code' => '+49', 'flag' => 'cf-de'],
		'Ghana' => ['code' => '+233', 'flag' => 'cf-gh'],
		'Greece' => ['code' => '+30', 'flag' => 'cf-gr'],
		'Grenada' => ['code' => '+1-473', 'flag' => 'cf-gd'],
		'Guatemala' => ['code' => '+502', 'flag' => 'cf-gt'],
		'Guinea' => ['code' => '+224', 'flag' => 'cf-gn'],
		'Guinea Bissau' => ['code' => '+245', 'flag' => 'cf-gw'],
		'Guyana' => ['code' => '+592', 'flag' => 'cf-gy'],
		'Haiti' => ['code' => '+509', 'flag' => 'cf-ht'],
		'Honduras' => ['code' => '+504', 'flag' => 'cf-hn'],
		'Hungary' => ['code' => '+36', 'flag' => 'cf-hu'],
		'Iceland' => ['code' => '+354', 'flag' => 'cf-is'],
		'India' => ['code' => '+91', 'flag' => 'cf-in'],
		'Indonesia' => ['code' => '+62', 'flag' => 'cf-id'],
		'Iran' => ['code' => '+98', 'flag' => 'cf-ir'],
		'Iraq' => ['code' => '+964', 'flag' => 'cf-iq'],
		'Ireland' => ['code' => '+353', 'flag' => 'cf-ie'],
		'Israel' => ['code' => '+972', 'flag' => 'cf-il'],
		'Italy' => ['code' => '+39', 'flag' => 'cf-it'],
		'Jamaica' => ['code' => '+1-876', 'flag' => 'cf-jm'],
		'Japan' => ['code' => '+81', 'flag' => 'cf-jp'],
		'Jordan' => ['code' => '+962', 'flag' => 'cf-jo'],
		'Kazakhstan' => ['code' => '+7', 'flag' => 'cf-kz'],
		'Kenya' => ['code' => '+254', 'flag' => 'cf-ke'],
		'Kiribati' => ['code' => '+686', 'flag' => 'cf-ki'],
		'Kuwait' => ['code' => '+965', 'flag' => 'cf-kw'],
		'Kyrgyzstan' => ['code' => '+996', 'flag' => 'cf-kg'],
		'Laos' => ['code' => '+856', 'flag' => 'cf-la'],
		'Latvia' => ['code' => '+371', 'flag' => 'cf-lv'],
		'Lebanon' => ['code' => '+961', 'flag' => 'cf-lb'],
		'Lesotho' => ['code' => '+266', 'flag' => 'cf-ls'],
		'Liberia' => ['code' => '+231', 'flag' => 'cf-lr'],
		'Libya' => ['code' => '+218', 'flag' => 'cf-ly'],
		'Liechtenstein' => ['code' => '+423', 'flag' => 'cf-li'],
		'Lithuania' => ['code' => '+370', 'flag' => 'cf-lt'],
		'Luxembourg' => ['code' => '+352', 'flag' => 'cf-lu'],
		'Madagascar' => ['code' => '+261', 'flag' => 'cf-mg'],
		'Malawi' => ['code' => '+265', 'flag' => 'cf-mw'],
		'Malaysia' => ['code' => '+60', 'flag' => 'cf-my'],
		'Maldives' => ['code' => '+960', 'flag' => 'cf-mv'],
		'Mali' => ['code' => '+223', 'flag' => 'cf-ml'],
		'Malta' => ['code' => '+356', 'flag' => 'cf-mt'],
		'Marshall Islands' => ['code' => '+692', 'flag' => 'cf-mh'],
		'Mauritania' => ['code' => '+222', 'flag' => 'cf-mr'],
		'Mauritius' => ['code' => '+230', 'flag' => 'cf-mu'],
		'Mexico' => ['code' => '+52', 'flag' => 'cf-mx'],
		'Micronesia' => ['code' => '+691', 'flag' => 'cf-fm'],
		'Moldova' => ['code' => '+373', 'flag' => 'cf-md'],
		'Monaco' => ['code' => '+377', 'flag' => 'cf-mc'],
		'Mongolia' => ['code' => '+976', 'flag' => 'cf-mn'],
		'Montenegro' => ['code' => '+382', 'flag' => 'cf-me'],
		'Morocco' => ['code' => '+212', 'flag' => 'cf-ma'],
		'Mozambique' => ['code' => '+258', 'flag' => 'cf-mz'],
		'Myanmar' => ['code' => '+95', 'flag' => 'cf-mm'],
		'Namibia' => ['code' => '+264', 'flag' => 'cf-na'],
		'Nauru' => ['code' => '+674', 'flag' => 'cf-nr'],
		'Nepal' => ['code' => '+977', 'flag' => 'cf-np'],
		'Netherlands' => ['code' => '+31', 'flag' => 'cf-nl'],
		'New Zealand' => ['code' => '+64', 'flag' => 'cf-nz'],
		'Nicaragua' => ['code' => '+505', 'flag' => 'cf-ni'],
		'Niger' => ['code' => '+227', 'flag' => 'cf-ne'],
		'Nigeria' => ['code' => '+234', 'flag' => 'cf-ng'],
		'North Korea' => ['code' => '+850', 'flag' => 'cf-kp'],
		'North Macedonia' => ['code' => '+389', 'flag' => 'cf-mk'],
		'Norway' => ['code' => '+47', 'flag' => 'cf-no'],
		'Oman' => ['code' => '+968', 'flag' => 'cf-om'],
		'Pakistan' => ['code' => '+92', 'flag' => 'cf-pk'],
		'Palau' => ['code' => '+680', 'flag' => 'cf-pw'],
		'Palestine State' => ['code' => '+970', 'flag' => 'cf-ps'],
		'Panama' => ['code' => '+507', 'flag' => 'cf-pa'],
		'Papua New Guinea' => ['code' => '+675', 'flag' => 'cf-pg'],
		'Paraguay' => ['code' => '+595', 'flag' => 'cf-py'],
		'Peru' => ['code' => '+51', 'flag' => 'cf-pe'],
		'Philippines' => ['code' => '+63', 'flag' => 'cf-ph'],
		'Poland' => ['code' => '+48', 'flag' => 'cf-pl'],
		'Portugal' => ['code' => '+351', 'flag' => 'cf-pt'],
		'Qatar' => ['code' => '+974', 'flag' => 'cf-qa'],
		'Romania' => ['code' => '+40', 'flag' => 'cf-ro'],
		'Russia' => ['code' => '+7', 'flag' => 'cf-ru'],
		'Rwanda' => ['code' => '+250', 'flag' => 'cf-rw'],
		'Saint Kitts and Nevis' => ['code' => '+1-869', 'flag' => 'cf-kn'],
		'Saint Lucia' => ['code' => '+1-758', 'flag' => 'cf-lc'],
		'Saint Vincent and the Grenadines' => ['code' => '+1-784', 'flag' => 'cf-vc'],
		'Samoa' => ['code' => '+685', 'flag' => 'cf-ws'],
		'San Marino' => ['code' => '+378', 'flag' => 'cf-sm'],
		'Sao Tome and Principe' => ['code' => '+239', 'flag' => 'cf-st'],
		'Saudi Arabia' => ['code' => '+966', 'flag' => 'cf-sa'],
		'Senegal' => ['code' => '+221', 'flag' => 'cf-sn'],
		'Serbia' => ['code' => '+381', 'flag' => 'cf-rs'],
		'Seychelles' => ['code' => '+248', 'flag' => 'cf-sc'],
		'Sierra Leone' => ['code' => '+232', 'flag' => 'cf-sl'],
		'Singapore' => ['code' => '+65', 'flag' => 'cf-sg'],
		'Slovakia' => ['code' => '+421', 'flag' => 'cf-sk'],
		'Slovenia' => ['code' => '+386', 'flag' => 'cf-si'],
		'Solomon Islands' => ['code' => '+677', 'flag' => 'cf-sb'],
		'Somalia' => ['code' => '+252', 'flag' => 'cf-so'],
		'South Africa' => ['code' => '+27', 'flag' => 'cf-za'],
		'South Korea' => ['code' => '+82', 'flag' => 'cf-kr'],
		'South Sudan' => ['code' => '+211', 'flag' => 'cf-ss'],
		'Spain' => ['code' => '+34', 'flag' => 'cf-es'],
		'Sri Lanka' => ['code' => '+94', 'flag' => 'cf-lk'],
		'Sudan' => ['code' => '+249', 'flag' => 'cf-sd'],
		'Suriname' => ['code' => '+597', 'flag' => 'cf-sr'],
		'Sweden' => ['code' => '+46', 'flag' => 'cf-se'],
		'Switzerland' => ['code' => '+41', 'flag' => 'cf-ch'],
		'Syria' => ['code' => '+963', 'flag' => 'cf-sy'],
		'Taiwan' => ['code' => '+886', 'flag' => 'cf-tw'],
		'Tajikistan' => ['code' => '+992', 'flag' => 'cf-tj'],
		'Tanzania' => ['code' => '+255', 'flag' => 'cf-tz'],
		'Thailand' => ['code' => '+66', 'flag' => 'cf-th'],
		'Togo' => ['code' => '+228', 'flag' => 'cf-tg'],
		'Tonga' => ['code' => '+676', 'flag' => 'cf-to'],
		'Trinidad and Tobago' => ['code' => '+1-868', 'flag' => 'cf-tt'],
		'Tunisia' => ['code' => '+216', 'flag' => 'cf-tn'],
		'Turkey' => ['code' => '+90', 'flag' => 'cf-tr'],
		'Turkmenistan' => ['code' => '+993', 'flag' => 'cf-tm'],
		'Tuvalu' => ['code' => '+688', 'flag' => 'cf-tv'],
		'Uganda' => ['code' => '+256', 'flag' => 'cf-ug'],
		'Ukraine' => ['code' => '+380', 'flag' => 'cf-ua'],
		'United Arab Emirates' => ['code' => '+971', 'flag' => 'cf-ae'],
		'United Kingdom' => ['code' => '+44', 'flag' => 'cf-gb'],
		'United States' => ['code' => '+1', 'flag' => 'cf-us'],
		'Uruguay' => ['code' => '+598', 'flag' => 'cf-uy'],
		'Uzbekistan' => ['code' => '+998', 'flag' => 'cf-uz'],
		'Vanuatu' => ['code' => '+678', 'flag' => 'cf-vu'],
		'Vatican City' => ['code' => '+379', 'flag' => 'cf-va'],
		'Venezuela' => ['code' => '+58', 'flag' => 'cf-ve'],
		'Vietnam' => ['code' => '+84', 'flag' => 'cf-vn'],
		'Yemen' => ['code' => '+967', 'flag' => 'cf-ye'],
		'Zambia' => ['code' => '+260', 'flag' => 'cf-zm'],
		'Zimbabwe' => ['code' => '+263', 'flag' => 'cf-zw'],

	);
	return $country_codes;
}

function phone_country_code_normalize($country_code)
{
	$digits = preg_replace('/\D+/', '', (string) $country_code);

	return $digits === '' ? '' : '+' . $digits;
}


function phone_number_digits($phone)
{
	return preg_replace('/\D+/', '', (string) $phone);
}


function normalize_phone_number($country_code, $phone)
{
	$phone = trim((string) $phone);
	$country_code = phone_country_code_normalize($country_code);

	if ($phone === '') {
		return '';
	}

	if (strpos($phone, '00') === 0) {
		$phone = '+' . substr($phone, 2);
	}

	if (strpos($phone, '+') === 0) {
		$digits = phone_number_digits($phone);
		return $digits === '' ? '' : '+' . $digits;
	}

	$digits = phone_number_digits($phone);
	if ($digits === '') {
		return '';
	}

	$country_digits = phone_number_digits($country_code);
	if ($country_digits !== '' && strpos($digits, $country_digits) === 0) {
		return '+' . $digits;
	}

	if ($country_code !== '') {
		$digits = ltrim($digits, '0');
		return $digits === '' ? '' : $country_code . $digits;
	}

	return $digits;
}


function phone_country_options($preferred_countries = array('United Kingdom', 'Nigeria', 'Canada'))
{
	$countries = country_codes();
	$options = array();

	foreach ($preferred_countries as $country) {
		if (isset($countries[$country])) {
			$options[$country] = $countries[$country];
			unset($countries[$country]);
		}
	}

	return $options;
}


function split_phone_number($phone, $default_country_code = '+44')
{
	$phone = trim((string) $phone);
	$default_country_code = phone_country_code_normalize($default_country_code);

	$result = array(
		'country_code' => $default_country_code,
		'local_number' => '',
		'full_number' => normalize_phone_number('', $phone),
	);

	if ($phone === '') {
		return $result;
	}

	$normalized = normalize_phone_number('', $phone);
	$digits = phone_number_digits($normalized);

	if ($digits === '') {
		return $result;
	}

	$codes = array();
	foreach (country_codes() as $country) {
		if (!empty($country['code'])) {
			$code = phone_country_code_normalize($country['code']);
			$codes[$code] = phone_number_digits($code);
		}
	}

	uksort($codes, function ($a, $b) {
		return strlen($b) - strlen($a);
	});

	foreach ($codes as $code => $code_digits) {
		if ($code_digits !== '' && strpos($digits, $code_digits) === 0) {
			$result['country_code'] = $code;
			$result['local_number'] = substr($digits, strlen($code_digits));
			$result['full_number'] = '+' . $digits;
			return $result;
		}
	}

	$result['local_number'] = $digits;
	return $result;
}


function render_phone_input($data = array())
{
	$ci = get_instance();
	return $ci->load->view('partials/phone_input', $data, TRUE);
}

function country_to_code($country_name)
{
	$countries = [
		'United States' => 'us',
		'United Kingdom' => 'gb',
		'Nigeria' => 'ng',
		'Canada' => 'ca',
		'France' => 'fr',
		'Germany' => 'de',
		// Add other country mappings...
	];
	return isset($countries[$country_name]) ? $countries[$country_name] : 'unknown';
}

function airport_states()
{
	$airports = array(
		'Abuja',
		'Lagos',
	);
	return $airports;
}

function ca_airports()
{
	$airports = array(
		'Calgary International Airport (YYC)',
		'Edmonton International Airport (YEG)',
		'Erik Nielsen Whitehorse International Airport (YXY)',
		'Fredericton International Airport (YFC)',
		'Gander International Airport (YQX)',
		'Greater Moncton Roméo LeBlanc International Airport (YQM)',
		'Halifax Stanfield International Airport (YHZ)',
		'Kelowna International Airport (YLW)',
		'Montréal–Trudeau International Airport (YUL)',
		'Ottawa Macdonald–Cartier International Airport (YOW)',
		'Québec City Jean Lesage International Airport (YQB)',
		'Regina International Airport (YQR)',
		'St. John\'s International Airport (YYT)',
		'Saskatoon International Airport (YXE)',
		'Thunder Bay International Airport (YQT)',
		'Toronto Pearson International Airport (YYZ)',
		'Vancouver International Airport (YVR)',
		'Winnipeg James Armstrong Richardson International Airport (YWG)'
	);
	return $airports;
}

function uk_airports()
{
	$airports = array(
		'Aberdeen International Airport',
		'Belfast International Airport',
		'Birmingham Airport',
		'Bristol Airport',
		'Cardiff Airport',
		'East Midlands Airport',
		'Edinburgh Airport',
		'Glasgow Airport',
		'Leeds Bradford Airport',
		'Liverpool John Lennon Airport',
		'London City Airport',
		'London Gatwick Airport',
		'London Heathrow Airport',
		'London Luton Airport',
		'London Stansted Airport',
		'Manchester Airport',
		'Newcastle International Airport',
		'Southampton Airport'
	);
	return $airports;
}

function ng_airports()
{
	$airports = array(
		'Abuja International Airport',
		'Lagos International Airport'
	);
	return $airports;
}


function admin_roles()
{
	$roles = array(
		'All Roles',
		'Announcement Manager',
		'News Manager',
		'Newsletter Manager',
		'Events Manager',
		'Gallery Manager',
		'Message Manager',
		'User Manager',
	);
	return $roles;
}


function staff_designations()
{
	$staff_designations = array(
		'MD/CEO',
		'ED Admin and Finance',
		'Head of Sales/Marketing',
		'Head of Media/ICT',
		'Head of Client Relations',
		'Personal Assistant',
		'ICT Personnel',
		'Sales',
	);
	return $staff_designations;
}


function educational_qualifications()
{
	$qualifications = [
		'FSLC',
		'SSCE',
		'NCE',
		'OND',
		'Degree',
		'Masters',
		'PhD',
		'Other',
		'None',
	];
	return $qualifications;
}


function get_firstname($full_name)
{ //get firstname from a string of names
	$full_name = trim($full_name);
	$names = explode(" ", $full_name); //break name string into an array of individual words
	if (count($names) > 1) { //name contains at least 2 words
		$first_name = $names[1]; //array index 1, likely firstname
	} else {
		$first_name = $names[0]; //array index 0
	}
	return $first_name;
}


function custom_validation_errors()
{
	if (validation_errors()) {
		return '<div class="alert alert-danger alert-dismissable text-center">
				<a href="#" class="close" data-dismiss="alert" aria-label="Close" title="Close"> &times; </a>'
			. validation_errors() .
			'</div>';
	}
}


function normalize_user_message($message, $fallback = 'Something went wrong. Please try again.')
{
	$message = html_entity_decode((string) $message, ENT_QUOTES, 'UTF-8');
	$message = strip_tags($message);
	$message = preg_replace('/\s+/', ' ', $message);
	$message = trim((string) $message);

	return $message !== '' ? $message : $fallback;
}


function first_validation_error($fallback = 'Please check the form and try again.')
{
	$CI = &get_instance();

	if (isset($CI->form_validation) && method_exists($CI->form_validation, 'error_array')) {
		$errors = $CI->form_validation->error_array();
		if (!empty($errors)) {
			$first_error = reset($errors);
			return normalize_user_message($first_error, $fallback);
		}
	}

	return normalize_user_message(validation_errors(), $fallback);
}


function flash_message_success($message)
{
	$CI = &get_instance(); //get instance of code igniter super object
	//success flash messages
	if (!$CI->session->flashdata($message)) {
		return;
	}
	if ($CI->session->flashdata($message)) {
		$response = '<div class="alert alert-success alert-dismissable text-center">
						<a href="#" class="close" data-dismiss="alert" aria-label="Close" title="Close"> &times; </a>'
			. $CI->session->flashdata($message) .
			'</div>';

		$CI->session->set_flashdata($message, false);
		return $response;
	}
}



function flash_message_danger($message)
{
	$CI = &get_instance(); //get instance of code igniter super object
	//danger flash messages
	if (!$CI->session->flashdata($message)) {
		return;
	}
	if ($CI->session->flashdata($message)) {
		$response = '<div class="alert alert-danger alert-dismissable text-center">
						<a href="#" class="close" data-dismiss="alert" aria-label="Close" title="Close"> &times; </a>'
			. $CI->session->flashdata($message) .
			'</div>';

		$CI->session->set_flashdata($message, false);
		return $response;
	}
}


function flash_message_warning($message)
{
	$CI = &get_instance(); //get instance of code igniter super object
	//warning flash messages
	if (!$CI->session->flashdata($message)) {
		return;
	}
	if ($CI->session->flashdata($message)) {
		$response = '<div class="alert alert-warning alert-dismissable text-center">
						<a href="#" class="close" data-dismiss="alert" aria-label="Close" title="Close"> &times; </a>'
			. $CI->session->flashdata($message) .
			'</div>';

		$CI->session->set_flashdata($message, false);
		return $response;
	}
}


function flash_message_info($message)
{
	$CI = &get_instance(); //get instance of code igniter super object
	//info flash messages
	if (!$CI->session->flashdata($message)) {
		return;
	}
	if ($CI->session->flashdata($message)) {
		$response = '<div class="alert alert-info alert-dismissable text-center">
						<a href="#" class="close" data-dismiss="alert" aria-label="Close" title="Close"> &times; </a>'
			. $CI->session->flashdata($message) .
			'</div>';

		$CI->session->set_flashdata($message, false);
		return $response;
	}
}


function custom_flash_message_success($message)
{
	$CI = &get_instance();

	// Check if flash data exists
	if ($CI->session->flashdata($message)) {
		$msg = $CI->session->flashdata($message);
		$title = $CI->session->flashdata('title') ?? 'Success';
		$timeout = $CI->session->flashdata('msg_timeout') ?? 6000;

		// Generate toastr success notification script
		echo "<script>
                window.addEventListener('DOMContentLoaded', function() {
                    toastr.success('{$msg}', '{$title}', {
                        progressBar: true,
                        timeOut: {$timeout}
                    });
                });
              </script>";

		// Clear the flash data
		$CI->session->set_flashdata($message, false);
	}
}



function custom_flash_message_danger($message)
{
	$CI = &get_instance();

	// Check if flash data exists
	if ($CI->session->flashdata($message)) {
		$msg = $CI->session->flashdata($message);
		$title = $CI->session->flashdata('title') ?? 'Error';
		$timeout = $CI->session->flashdata('msg_timeout') ?? 5000;

		// Generate toastr error notification script
		echo "<script>
                window.addEventListener('DOMContentLoaded', function() {
                    toastr.error('{$msg}', '{$title}', {
                        progressBar: true,
                        timeOut: {$timeout}
                    });
                });
              </script>";

		// Clear the flash data
		$CI->session->set_flashdata($message, false);
	}
}


function generate_snippet($string, $max_characters)
{
	$snippet = mb_strimwidth(strip_tags($string), 0, $max_characters, "...");
	return $snippet;
}

// Get Date difference
function get_date_difference($date1, $date2)
{
	$datetime1 = date_create($date1);
	$datetime2 = date_create($date2);
	$interval = date_diff($datetime1, $datetime2);
	return $interval->format('%a');
}


/**
 * Return the first travel date still open for booking at the given UK time.
 * Travellers close at 6:00 p.m. on the day before departure.
 */
function traveller_minimum_bookable_date($now = null)
{
	$timezone = new DateTimeZone('Europe/London');

	if ($now instanceof DateTimeInterface) {
		$local_now = new DateTimeImmutable($now->format('Y-m-d H:i:s'), $now->getTimezone());
		$local_now = $local_now->setTimezone($timezone);
	} else {
		$local_now = new DateTimeImmutable('now', $timezone);
	}

	$days_ahead = $local_now->format('H:i:s') < '18:00:00' ? 1 : 2;

	return $local_now
		->setTime(0, 0, 0)
		->modify('+' . $days_ahead . ' days')
		->format('Y-m-d');
}


function traveller_is_bookable_by_cutoff($travel_date, $now = null)
{
	$travel_date = substr(trim((string) $travel_date), 0, 10);
	if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $travel_date)) {
		return false;
	}

	return $travel_date >= traveller_minimum_bookable_date($now);
}


function x_day_number($date)
{ //eg 23
	return date("d", strtotime($date));
}


function x_day_ordinal($date)
{ //eg 23rd
	return date("jS", strtotime($date));
}


function x_month_short($date)
{ //eg Aug
	return date("M", strtotime($date));
}


function x_month_long($date)
{ //eg August
	return date("F", strtotime($date));
}


function x_year_short($date)
{ //eg 18
	return date("y", strtotime($date));
}


function x_year_long($date)
{ //eg 2018
	return date("Y", strtotime($date));
}

function x_month_year($date)
{ //format date in the form eg August, 2018 from timestamp in db
	return date("F, Y", strtotime($date));
}


function x_date($date)
{ //format date in the form eg 23rd Aug, 2018 from timestamp in db
	return date("jS M, Y", strtotime($date));
}

function x_dates($date)
{ //format date in the form eg 23rd Aug, 2018 from timestamp in db
	return date("jS M, Y", $date);
}


function x_date_full($date)
{ //format date in the form eg 23rd August, 2018 from timestamp in db
	return date("jS F, Y", strtotime($date));
}

function x_date_month_time_full($date)
{ //format date in the form eg 23rd August, 2018 21:49 PM from timestamp in db
	return date("jS M, Y h:i A", strtotime($date));
}


function x_datetime_full($date)
{ //format date in the form eg 23rd August, 2018 21:49 PM from timestamp in db
	return date("jS F, Y h:i A", strtotime($date));
}


function check_date($date)
{
	return ($date != NULL) ? x_date($date) : '';
}


function x_time_12hour($date)
{ //eg 05:20 PM
	return date("h:i A", strtotime($date));
}


function x_time_period($date)
{ //eg 05:20 PM
	return date("A", strtotime($date));
}


function x_time_12hours($date)
{ //eg 05:20
	return date("h:i", strtotime($date));
}


function x_time_24hour($date)
{ //eg 17:20
	return date("h:i A", strtotime($date));
}


function default_calendar_date()
{ //default date for bootstrap calendar box
	$current_day = date('Y/m/d'); //in the format yyyy/mm/dd
	return $current_day;
}


function default_html_date()
{ //default date for html calendar box
	$current_day = date('m/d/Y'); //in the format mm/dd/yyyy
	return $current_day;
}


function get_month_value_short($value)
{
	switch ($value) {
		case '01':
			return 'Jan';
			break;
		case '02':
			return 'Feb';
			break;
		case '03':
			return 'Mar';
			break;
		case '04':
			return 'Apr';
			break;
		case '05':
			return 'May';
			break;
		case '06':
			return 'Jun';
			break;
		case '07':
			return 'Jul';
			break;
		case '08':
			return 'Aug';
			break;
		case '09':
			return 'Sep';
			break;
		case '10':
			return 'Oct';
			break;
		case '11':
			return 'Nov';
			break;
		case '12':
			return 'Dec';
			break;
	}
}


function get_month_value_long($value)
{
	switch ($value) {
		case '01':
			return 'January';
			break;
		case '02':
			return 'February';
			break;
		case '03':
			return 'March';
			break;
		case '04':
			return 'April';
			break;
		case '05':
			return 'May';
			break;
		case '06':
			return 'June';
			break;
		case '07':
			return 'July';
			break;
		case '08':
			return 'August';
			break;
		case '09':
			return 'September';
			break;
		case '10':
			return 'October';
			break;
		case '11':
			return 'November';
			break;
		case '12':
			return 'December';
			break;
	}
}


function get_month_value_short_array()
{
	$data = array(
		'01' => 'Jan',
		'02' => 'Feb',
		'03' => 'Mar',
		'04' => 'Apr',
		'05' => 'May',
		'06' => 'Jun',
		'07' => 'Jul',
		'08' => 'Aug',
		'09' => 'Sep',
		'10' => 'Oct',
		'11' => 'Nov',
		'12' => 'Dec'
	);
	return $data;
}


function get_month_value_long_array()
{
	$data = array(
		'01' => 'January',
		'02' => 'February',
		'03' => 'March',
		'04' => 'April',
		'05' => 'May',
		'06' => 'June',
		'07' => 'July',
		'08' => 'August',
		'09' => 'September',
		'10' => 'October',
		'11' => 'November',
		'12' => 'December'
	);
	return $data;
}


function time_ago($time)
{ //return time in ago
	//add mysql-server time difference to time;
	$time_diff = mysql_time_difference;
	$time = strtotime("+$time_diff hours", strtotime($time));
	$now = time(); //current time
	$units = 1; //units to show... eg. 9 hours ago, 3 weeks ago.
	return strtolower(timespan($time, $now, $units)) . ' ago';
}


function get_last_login_ago($last_login)
{
	if ($last_login == NULL) {
		return '<span class="text-danger">Unknown</span>';
	}
	//add mysql-server time difference to time;
	//$time_diff = mysql_time_difference;
	$last_login = strtotime($last_login);
	//$last_login = strtotime("+$time_diff hours", strtotime($last_login));
	$now = time(); //current time
	$units = 1; //units to show... eg. 9 hours ago, 3 weeks ago.
	if (($now - $last_login) <= login_refresh_time) {
		return '<span class="text-success text-bold">Online<sup><i class="fa fa-dot-circle-o fa-pulse"></i></sup></span>';
	} else {
		return strtolower(timespan($last_login, $now, $units)) . ' ago';
	}
}


function get_ordinal_number($number)
{
	//NOTE: There is a CI4 helper function for this purpose using the inflector helper
	$ends = array('th', 'st', 'nd', 'rd', 'th', 'th', 'th', 'th', 'th', 'th');
	if ((($number % 100) >= 11) && (($number % 100) <= 13)) {
		$ordninal = $number . 'th';
	} else {
		$ordninal = $number . $ends[$number % 10];
	}
	return $ordninal;
}


function get_ordinal_string($number)
{
	//NOTE: There is a CI4 helper function for this purpose using the inflector helper
	$ends = array('th', 'st', 'nd', 'rd', 'th', 'th', 'th', 'th', 'th', 'th');
	if ((($number % 100) >= 11) && (($number % 100) <= 13)) {
		$ordninal = 'th';
	} else {
		$ordninal = $ends[$number % 10];
	}
	return $ordninal;
}


function get_slug($title)
{ //get slug from titles and captions for use in URL
	$title = str_replace(' ', '-', $title); //replace space in title with hyphen
	$slug = preg_replace('/[^A-Za-z0-9\-]/', '', $title); //allowed xters. Otherwise, remove
	return strtolower($slug);
}


function radio_value($current_value, $option_value)
{
	//check the selected radio value and set it as default (helpful when editing an entity that has a radio field)
	//this makes use of CI's set_radio() 3rd argument, which sets a radio field as default by setting its value to TRUE
	return ($current_value == $option_value) ? TRUE : NULL;
}


function generate_image_thumb($file_name, $width, $height)
{ //function to resize image while maintaining aspect ratio
	$CI = &get_instance(); //get instance of code igniter super object
	//config for image library
	$config['image_library'] = 'gd2';
	$config['source_image'] = $CI->upload->upload_path . $file_name;
	$config['create_thumb'] = TRUE;
	$config['maintain_ratio'] = TRUE;
	$config['width'] = $width;
	$config['height'] = $height;

	//load image library
	$CI->load->library('image_lib', $config);

	//resize image
	$CI->image_lib->resize();

	// handle if there is any problem
	if (!$CI->image_lib->resize()) {
		return $file_name; //if resize fails, return original image
	} else {
		$suffix = '_thumb.'; //eg cat.jpg becomes cat_thumb.jpg
		$image_thumb = str_ireplace('.', $suffix, $file_name); //add suffix
		return $image_thumb;
	}
}


function generate_ref_id($id)
{
	switch ($id) {
		case in_array($id, range(1, 9)): //1 to 9, prepend 6 zeros to id
			$ref_id = 'SMB202034QWR000000' . $id;
			break;
		case in_array($id, range(10, 99)): //10 to 99, prepend 5 zeros to id
			$ref_id = 'SMB202034QWR00000' . $id;
			break;
		case in_array($id, range(100, 999)): //100 to 999, prepend 4 zeros to id
			$ref_id = 'SMB202034QWR0000' . $id;
			break;
		case in_array($id, range(1000, 9999)): //1000 to 9999, prepend 3 zeros to id
			$ref_id = 'SMB202034QWR000' . $id;
			break;
		case in_array($id, range(10000, 99999)): //10000 to 99999, prepend 2 zeros to id
			$ref_id = 'SMB202034QWR00' . $id;
			break;
		case in_array($id, range(100000, 999999)): //100000 to 999999, prepend 1 zero to id
			$ref_id = 'SMB202034QWR0' . $id;
			break;
		default: //1000000+, return id as is
			$ref_id = $id;
			break;
	}
	return $ref_id;
}


function generate_tracking_id($length = 6)
{
	$characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
	$code = 'SMB';
	$max = strlen($characters) - 1;

	for ($i = 0; $i < $length; $i++) {
		$rand = mt_rand(0, $max);
		$code .= $characters[$rand];
	}

	return $code;
}


if (!function_exists('generate_unique_tracking_id')) {
	function generate_unique_tracking_id($table = 'bookings', $column = 'tracking_id', $length = 6)
	{
		$code = generate_tracking_id($length);

		while (isValue($table, $column, $code)) {
			$code = generate_tracking_id($length);
		}

		return $code;
	}
}


function generate_verification_code()
{
	$characters = '0123456789';
	$max = strlen($characters) - 1;
	$code = '';  // Initialize $code

	for ($i = 0; $i < 6; $i++) {
		$rand = random_int(0, $max); // Generate a cryptographically secure random index
		$code .= $characters[$rand];  // Append the random character
	}

	return $code;  // Return strictly 6 characters
}


function auth_throttle_check($key, $max_attempts, $window_seconds)
{
	$CI = &get_instance();
	$CI->load->driver('cache', array(
		'adapter' => 'file',
		'backup'  => 'dummy',
	));

	$cache_key = 'auth_throttle:' . sha1($key);
	$entry = $CI->cache->get($cache_key);
	$now = time();

	if (!is_array($entry)) {
		$entry = array(
			'count' => 0,
			'window_started_at' => $now,
			'blocked_until' => 0,
		);
	}

	if (!empty($entry['blocked_until']) && (int) $entry['blocked_until'] > $now) {
		return array(
			'allowed' => false,
			'retry_after' => (int) $entry['blocked_until'] - $now,
		);
	}

	if ((int) $entry['window_started_at'] + $window_seconds <= $now) {
		$entry = array(
			'count' => 0,
			'window_started_at' => $now,
			'blocked_until' => 0,
		);
	}

	return array(
		'allowed' => true,
		'retry_after' => 0,
		'entry' => $entry,
		'cache_key' => $cache_key,
	);
}


function auth_throttle_hit($key, $max_attempts, $window_seconds)
{
	$CI = &get_instance();
	$CI->load->driver('cache', array(
		'adapter' => 'file',
		'backup'  => 'dummy',
	));

	$state = auth_throttle_check($key, $max_attempts, $window_seconds);
	if (!$state['allowed']) {
		return $state;
	}

	$entry = $state['entry'];
	$entry['count'] = (int) $entry['count'] + 1;
	$now = time();

	if ((int) $entry['count'] >= $max_attempts) {
		$entry['blocked_until'] = $now + $window_seconds;
	}

	$CI->cache->save($state['cache_key'], $entry, $window_seconds);

	return array(
		'allowed' => empty($entry['blocked_until']),
		'retry_after' => !empty($entry['blocked_until']) ? ((int) $entry['blocked_until'] - $now) : 0,
	);
}


function auth_throttle_clear($key)
{
	$CI = &get_instance();
	$CI->load->driver('cache', array(
		'adapter' => 'file',
		'backup'  => 'dummy',
	));

	return $CI->cache->delete('auth_throttle:' . sha1($key));
}


function auth_throttle_message($retry_after, $action = 'request')
{
	$retry_after = max(1, (int) $retry_after);
	$minutes = (int) ceil($retry_after / 60);
	return 'Too many ' . $action . ' attempts. Please wait about ' . $minutes . ' minute' . ($minutes === 1 ? '' : 's') . ' and try again.';
}


function getRandomName($length = 10)
{
	$characters = '0123456789abcdefghijklmnopqrstuvwxyz';
	$randomString = '';
	for ($i = 0; $i < $length; $i++) {
		$randomString .= $characters[rand(0, strlen($characters) - 1)];
	}
	return $randomString;
}



function hash_password($password)
{
	return password_hash($password, PASSWORD_DEFAULT);
}


if (!function_exists('isValue')) {
	function isValue($table, $column, $value)
	{
		// Get CodeIgniter instance
		$CI = &get_instance();

		// Load database library
		$CI->load->database();

		// Query to check if value exists in the specified column of the specified table
		$query = $CI->db->select($column)
			->from($table)
			->where($column, $value)
			->get();

		// Check if there's a row with the specified value in the specified column
		return ($query->num_rows() > 0);
	}
}


function generate_image_preview()
{ //generate image preview
	require "application/helpers/templates/image_preview.php";
}


function pagination_links($links, $ul_class)
{
	$link_list = "";
	foreach ($links as $link) {
		$link_list .= '<li>' . $link . '</li>';
	}
	$pagination_links = '<ul class="' . $ul_class . '">'
		. $link_list .
		'</ul>';
	return $pagination_links;
}


function user_avatar_table($user_photo, $image_src, $default_avatar)
{
	if (empty($user_photo) || empty($image_src)) {
		return '<img class="avatar" src="' . $default_avatar . '" />';
	}

	$image_url_path = parse_url($image_src, PHP_URL_PATH);
	$base_url_path = parse_url(base_url(), PHP_URL_PATH);
	$relative_path = $image_url_path ?: '';

	if ($base_url_path && strpos($relative_path, $base_url_path) === 0) {
		$relative_path = substr($relative_path, strlen($base_url_path));
	}

	$absolute_path = FCPATH . ltrim($relative_path, '/');
	$file_extension = strtolower(pathinfo((string) $user_photo, PATHINFO_EXTENSION));
	$is_pdf = ($file_extension === 'pdf');
	$file_exists = ($relative_path !== '') && is_file($absolute_path);

	if (!$file_exists) {
		return '<img class="avatar" src="' . $default_avatar . '" />';
	}

	$secure_href = $image_src;
	$is_selfie = (strpos($relative_path, 'assets/selfie/') === 0);
	$is_id_card = (strpos($relative_path, 'assets/id_cards/') === 0);
	$is_utility = (strpos($relative_path, 'assets/utility/') === 0);
	$is_itinerary = (strpos($relative_path, 'assets/itinerary/') === 0);
	if ($is_selfie) {
		$secure_href = base_url('file/selfie/' . rawurlencode($user_photo));
	} elseif ($is_id_card) {
		$secure_href = base_url('file/id_cards/' . rawurlencode($user_photo));
	} elseif ($is_utility) {
		$secure_href = base_url('file/utility/' . rawurlencode($user_photo));
	} elseif ($is_itinerary) {
		$secure_href = base_url('file/itinerary/' . rawurlencode($user_photo));
	}

	$thumbnail_src = $is_pdf ? pdf_icon : $secure_href;

	if ($is_pdf || $is_selfie || $is_id_card || $is_utility || $is_itinerary) {
		return '<a target="_blank" rel="noopener" href="' . $secure_href . '"><img class="avatar" src="' . $thumbnail_src . '" /></a>';
	}

	return '<a href="' . $secure_href . '" class="smb-file-preview" data-preview-src="' . $secure_href . '" data-preview-title="Document Preview"><img class="avatar" src="' . $thumbnail_src . '" /></a>';
}

function traveller_itinerary_table_link($itinerary_file, $file_src, $default_avatar)
{
	if (empty($itinerary_file) || empty($file_src)) {
		return '<img class="avatar" src="' . $default_avatar . '" />';
	}

	$file_url_path = parse_url($file_src, PHP_URL_PATH);
	$base_url_path = parse_url(base_url(), PHP_URL_PATH);
	$relative_path = $file_url_path ?: '';

	if ($base_url_path && strpos($relative_path, $base_url_path) === 0) {
		$relative_path = substr($relative_path, strlen($base_url_path));
	}

	$absolute_path = FCPATH . ltrim($relative_path, '/');

	if ($relative_path === '' || !is_file($absolute_path)) {
		return '<img class="avatar" src="' . $default_avatar . '" />';
	}

	$file_extension = strtolower(pathinfo((string) $itinerary_file, PATHINFO_EXTENSION));
	$secure_href = base_url('file/itinerary/' . rawurlencode($itinerary_file));
	$thumbnail_src = ($file_extension === 'pdf') ? pdf_icon : $secure_href;

	return '<a target="_blank" rel="noopener noreferrer" href="' . $secure_href . '"><img class="avatar" src="' . $thumbnail_src . '" /></a>';
}

function traveller_destination_label($arrival_state, $destination, $destination_area = '')
{
	$parts = array_filter(array(
		trim((string) $arrival_state),
		trim((string) $destination_area),
		trim((string) $destination),
	));

	return implode(', ', $parts);
}


function checkbox_bulk_action($id)
{
	return '<input type="checkbox" class="flat bulk_select_box" name="check_bulk_action[]" value="' . $id . '" />';
}


function bulk_select_options($options)
{
	$select_options = "";
	foreach ($options as $value => $caption) {
		$select_options .= '<option value="' . $value . '" >' . $caption . '</option>';
	}
	return $select_options;
}


function modal_bulk_actions($form_url, $options)
{
	require "application/helpers/templates/modals/modal_bulk_actions.php";
}


function modal_bulk_actions_alt($form_url, $options)
{
	require "application/helpers/templates/modals/modal_bulk_actions_alt.php";
}


function delete_bulk_items($column, $table)
{ //remind to remove
	$CI = &get_instance();
	$row_id = $CI->input->post('check_bulk_action', TRUE);
	foreach ($row_id as $id) {
		$CI->db->delete($table, array($column => $id));
	}
}


/* ---------- Shared admin modal pieces (black-header modal pattern) ---------- */
function smb_modal_header($title, $sub = '', $title_id = '')
{
	$id = $title_id !== '' ? ' id="' . html_escape($title_id) . '"' : '';
	$sub = trim((string) $sub) !== '' ? '<p class="smb-mh-sub">' . $sub . '</p>' : '';
	return '<div class="modal-header"><div class="smb-mh-text"><h4 class="modal-title"' . $id . '>' . $title . '</h4>' . $sub . '</div>'
		. '<button type="button" class="smb-mx" data-dismiss="modal" aria-label="Close">&times;</button></div>';
}

/* One button in an actions pop-up, the same as on the users and bookings lists. $attrs holds href / data-* attributes. */
function smb_action($label, $icon, $attrs, $extra_class = '')
{
	$tag = strpos($attrs, 'href=') === false ? 'button' : 'a';

	return '<p><' . $tag . ' type="button" ' . $attrs . ' class="btn btn-default btn-sm btn-block action-btn clickable' . ($extra_class !== '' ? ' ' . $extra_class : '') . '"> '
		. $icon . ' &nbsp; ' . $label . ' </' . $tag . '></p>';
}

/* Bag space as one bar: used and available against the original space. */
function smb_bag_space($original, $used, $available, $label = 'Bag space')
{
	$original = (float) $original;
	$used = max(0, (float) $used);
	$available = max(0, (float) $available);
	$total = max($original, $used + $available, 0.0001);
	$kg = function ($value) {
		return rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.') . ' KG';
	};
	return '<div class="smb-space">'
		. '<div class="smb-space-head"><span>' . html_escape($label) . '</span><span class="smb-space-total">Original bag space <b>' . $kg($original) . '</b></span></div>'
		. '<div class="smb-space-bar" role="img" aria-label="' . $kg($used) . ' used, ' . $kg($available) . ' available of ' . $kg($original) . '">'
		. '<i class="is-used" style="width:' . round($used / $total * 100, 2) . '%"></i>'
		. '<i class="is-free" style="width:' . round($available / $total * 100, 2) . '%"></i></div>'
		. '<div class="smb-space-legend">'
		. '<span><i class="is-used"></i>Used <b>' . $kg($used) . '</b></span>'
		. '<span><i class="is-free"></i>Available <b>' . $kg($available) . '</b></span>'
		. '</div></div>';
}

/* Traveller actions menu rows (Upcoming and All Travellers). Customer Support gets the reduced set. */
function smb_traveller_actions($traveller)
{
	$id = (int) $traveller->id;
	$profile = base_url('admin_travellers/traveller_profile/' . $id);
	$modal = function ($target) use ($id) {
		return 'href="#" data-toggle="modal" data-target="#' . $target . $id . '"';
	};
	$view = smb_action('View Traveller', '<i class="las la-user" style="color: green"></i>', 'href="' . $profile . '"');
	$parcels = smb_action('Manage Parcels', '<i class="las la-box-open" style="color: #f36b24"></i>', 'href="' . $profile . '#parcels"');
	$add = smb_action('Add Bag Space', '<i class="las la-plus" style="color: green"></i>', $modal('add_bag'));
	$remove = smb_action('Remove Bag Space', '<i class="las la-minus" style="color: red"></i>', $modal('remove_bag'));
	$offline = smb_action('Offline Booking', '<i class="las la-file-invoice" style="color: grey"></i>', $modal('offline'));
	$lock = smb_action('Lock Bag', '<i class="las la-briefcase" style="color: green"></i>', 'href="' . base_url('admin_travellers/lock_traveller_bag/' . $id) . '"');

	if (get_instance()->get_admin_role() === 'customer_support') {
		return $view . $parcels . $add . $remove . (!$traveller->bag_locked ? $lock : '') . $offline;
	}

	if (!empty($traveller->bag_locked)) {
		$lock = smb_action('Unlock Bag', '<i class="las la-lock-open" style="color: orange"></i>', 'href="' . base_url('admin_travellers/unlock_traveller_bag/' . $id) . '"');
	}
	return $view . $parcels
		. smb_action('Update Traveller', '<i class="las la-pen" style="color: blue"></i>', 'href="' . base_url('admin_travellers/update_traveller/' . $id) . '"')
		. smb_action('Recycle Traveller', '<i class="las la-recycle" style="color: blue"></i>', 'href="' . base_url('admin_travellers/recycle_traveller/' . $id) . '"')
		. $add . $remove . $lock . $offline
		. smb_action('Unapprove Traveller', '<i class="las la-ban" style="color: red"></i>', 'href="' . base_url('admin_travellers/unapprove_traveller/' . $id) . '"')
		. smb_action('Delete', '<i class="las la-trash" style="color: red"></i>', $modal('delete'));
}

/* Route and date line under a traveller's name in modal headers. */
function smb_traveller_modal_sub($traveller)
{
	$route = array_filter(array(trim((string) ($traveller->location ?? '')), trim((string) ($traveller->destination ?? ''))));
	$parts = array();
	if ($route) {
		$parts[] = html_escape(implode(' → ', $route));
	}
	if (!empty($traveller->travel_date)) {
		$parts[] = html_escape(date('j M Y', strtotime($traveller->travel_date)));
	}
	if (isset($traveller->available_space)) {
		$parts[] = html_escape(rtrim(rtrim(number_format((float) $traveller->available_space, 1, '.', ''), '0'), '.')) . ' KG available';
	}
	return implode(' · ', $parts);
}

/* The actions menu modal plus the bag space and offline booking modals it opens. */
function smb_traveller_modals($traveller, $actions, $original_space, $user_options, $bag_space_options)
{
	$id = (int) $traveller->id;
	$name = html_escape($traveller->fullname);
	$sub = smb_traveller_modal_sub($traveller);
	$space = smb_bag_space($traveller->original_bag_space, $traveller->used_space ?? 0, $traveller->available_space ?? 0);
	$bag = function ($kind) use ($id, $name, $traveller, $original_space, $space) {
		$add = $kind === 'add';
		$verb = $add ? 'Add' : 'Remove';
		$target = $add ? 'add_bag' : 'remove_bag';
		$url = $add ? 'admin_travellers/add_traveller_bag_space/' : 'admin_travellers/remove_traveller_bag_space/';
		return '<div class="modal fade admin-form-modal smb-modal smb-modal-sm" id="' . $target . $id . '" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="' . $target . '_title_' . $id . '">
				<div class="modal-dialog"><div class="modal-content">
					' . smb_modal_header($verb . ' bag space', $name, $target . '_title_' . $id) . '
					' . form_open_multipart($url . $id, 'id="' . $target . '_form_' . $id . '" class="admin-form-modal__form"') . '
					<div class="modal-body">
						' . $space . '
						<div class="form-group">
							<label class="form-control-label" for="' . $target . '_space_' . $id . '">Bag space to ' . strtolower($verb) . '</label>
							<select class="form-control select2-user smb-bag-change" name="selected_space" id="' . $target . '_space_' . $id . '" data-original="' . (float) $traveller->original_bag_space . '" data-direction="' . ($add ? '1' : '-1') . '" required>
								' . $original_space . '
							</select>
						</div>
						<div class="smb-result"><span>Original after this change</span><b data-bag-result></b></div>
						<small class="admin-form-modal__note">Selected space will be ' . ($add ? 'added to' : 'removed from') . ' the original bag space.</small>
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
						<button type="submit" class="btn btn-primary smb-dark">' . $verb . ' bag space</button>
					</div>
					' . form_close() . '
				</div></div>
			</div>';
	};
	$person = function ($type, $title) use ($id) {
		$fields = array(
			array('name', 'Full name', 'text', true),
			array('email', 'Email', 'email', false),
		);
		$html = '<div class="smb-msec">
				<h5 class="admin-offline-booking-section-title">' . $title . '</h5>
				<label class="admin-offline-booking-autofill smb-mtick" for="autofill-' . $type . '-' . $id . '">
					<input class="form-check-input autofill-' . $type . '" type="checkbox" id="autofill-' . $type . '-' . $id . '"> Fill with selected SMB User details
				</label>
			</div>
			<div class="smb-mgrid">
				<div class="smb-mfull"><label>Full Name *</label><input type="text" name="' . $type . '_name" class="form-controls" required></div>
				<div><label>Email *</label><input type="email" name="' . $type . '_email" class="form-controls" required></div>
				' . render_phone_input(array(
					'wrapper_class' => 'smb-mphone',
					'field_name' => $type . '_phone',
					'country_code_name' => $type . '_country_code',
					'country_code_id' => 'offline_' . $type . '_country_' . $id,
					'input_id' => 'offline_' . $type . '_phone_' . $id,
					'label' => 'Phone',
					'required' => true,
					'input_class' => 'form-controls smb-phone-input__number',
					'select_class' => 'form-controls smb-phone-input__country',
				)) . '
				<div class="smb-mfull"><label>Address *</label><input type="text" name="' . $type . '_address" class="form-controls" required></div>
				<div><label>City *</label><input type="text" name="' . $type . '_locality" class="form-controls" required></div>
				<div><label>Postal Code *</label><input type="text" name="' . $type . '_postcode" class="form-controls" required></div>
			</div>';
		return $html;
	};

	return '
		<div class="modal fade smb-modal smb-modal-sm" id="options' . $id . '" tabindex="-1" role="dialog" aria-labelledby="options_title_' . $id . '">
			<div class="modal-dialog"><div class="modal-content">
				' . smb_modal_header('Actions: ' . $name, '', 'options_title_' . $id) . '
				<div class="modal-body">' . $actions . '</div>
			</div></div>
		</div>
		' . $bag('add') . $bag('remove') . '
		<div class="modal fade admin-form-modal admin-offline-booking-modal smb-modal smb-modal-lg" id="offline' . $id . '" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="offline_booking_title_' . $id . '">
			<div class="modal-dialog"><div class="modal-content">
				' . smb_modal_header('Offline booking', $name . ($sub !== '' ? ' · ' . $sub : ''), 'offline_booking_title_' . $id) . '
				' . form_open_multipart('admin_travellers/add_offline_booking/' . $id, 'id="offline_booking_form_' . $id . '" class="admin-form-modal__form admin-offline-booking-form"') . '
				<div class="modal-body admin-offline-booking-body">
					<div class="form-group">
						<label class="form-control-label" for="user_id_' . $id . '">SMB User *</label>
						<select name="user_id" id="user_id_' . $id . '" class="form-control select2-user" required>
							<option value="">-- Select User --</option>
							' . $user_options . '
						</select>
						<small class="smb-hint">The account the booking is recorded under.</small>
					</div>
					' . $person('agent', 'Agent Details') . $person('receiver', 'Receiver Details') . '
					<div class="smb-msec"><h5 class="admin-offline-booking-section-title">Bag Space Details</h5></div>
					<div class="form-group">
						<label class="form-control-label" for="offline_space_' . $id . '">How much Bag Space was bought? *</label>
						<select class="form-control select2container" name="selected_space" id="offline_space_' . $id . '" required>
							' . $bag_space_options . '
						</select>
					</div>
				</div>
				<div class="modal-footer admin-offline-booking-footer">
					<button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
					<button type="submit" class="btn btn-primary smb-dark"><span id="btn_text">Add booking</span><span id="loading_icon" style="display: none;"><i class="las la-spinner la-spin"></i></span></button>
				</div>
				' . form_close() . '
			</div></div>
		</div>';
}

function modal_delete_confirm($id, $title, $item, $url, $custom_msg = NULL)
{
	$noun = preg_replace('/s$/', '', (string) $item);
	$name = html_escape(trim(strip_tags((string) $title)));
	$extra = $custom_msg ? '<p class="smb-confirm-text" style="margin-top:10px">' . $custom_msg . '</p>' : '';
	return '<div class="modal fade smb-modal smb-modal-sm" id="delete' . $id . '" tabindex="-1" role="dialog" aria-labelledby="delete_title_' . $id . '">
			<div class="modal-dialog">
				<div class="modal-content">
					<div class="modal-header">
						<div class="smb-mh-text"><h4 class="modal-title" id="delete_title_' . $id . '">Delete ' . html_escape($noun) . '</h4></div>
						<button type="button" class="smb-mx" data-dismiss="modal" aria-label="Close">&times;</button>
					</div>
					<div class="modal-body">
						<span class="smb-danger-ic"><i class="las la-trash" aria-hidden="true"></i></span>
						<h5 class="smb-confirm-title">Delete ' . $name . '?</h5>
						<p class="smb-confirm-text">This permanently deletes this ' . html_escape($noun) . '. It can&rsquo;t be undone.</p>' . $extra . '
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
						<a class="btn btn-danger" role="button" href="' . base_url($url . '/' . $id) . '">Delete ' . html_escape($noun) . '</a>
					</div>
				</div>
			</div>
		</div>';
}


function user_titles()
{
	$titles = [
		'Mr.',
		'Mrs.',
		'Miss',
		'Mz.',
		'Dr.',
		'Barr.',
		'Engr.',
		'Lt.',
		'Capt.',
		'Chief',
		'Rev.',
		'Pst.',
		'Apst.'
	];

	return $titles;
}


function select_options_vk($options_arr, $selected_val = NULL)
{
	$options = "";
	foreach ($options_arr as $option) {
		$selected = $option == $selected_val ? 'selected' : NULL;
		$options .= '<option ' . $selected . ' value="' . $option . '">' . $option . '</option>';
	}
	echo $options;
}


if (!function_exists('isAssoc')) {
	/**
	 * --------------------------------------------------------------
	 * Is Associative Array ?
	 * --------------------------------------------------------------
	 * Checks to see if the array provided is an ` Associative Array `.
	 *
	 * @param	Array $array
	 * @return	Bool    `True` if value is an Associative Array, `False` otherwise
	 *
	 */
	function isAssoc($array): bool
	{
		return is_array($array) and (array_values($array) !== $array);
	}
}


if (!function_exists('extractKeys')) {
	function extractKeys(array $data, array $keys)
	{
		$result = array();

		foreach ($keys as $key) {
			if (array_key_exists($key, $data)) {
				$result[$key] = $data[$key];
			}
		}

		return $result;
	}
}


if (!function_exists('valueRemoveKeys')) {
	function valueRemoveKeys($assoc_array, $values_to_remove)
	{
		foreach ($assoc_array as $key => $value) {
			if (in_array($value, $values_to_remove)) {
				unset($assoc_array[$key]);
			}
		}
		return $assoc_array;
	}
}


if (!function_exists('print_p')) {
	function print_p($val)
	{
		echo "<pre>";
		print_r($val);
		echo "</pre>";
	}
}


function isFileInputEmpty($fileInputName)
{
	if (empty($_FILES[$fileInputName]['name'])) {
		return true; // File input is empty
	} else {
		return false; // File input is not empty
	}
}


if (! function_exists('addSeperator')) {
	function addSeperator($string, $blocks, $separator = "-")
	{
		$result = '';
		$string_length = strlen($string);
		$index = 0;
		foreach ($blocks as $length) {
			$section = substr($string, $index, $length);
			$result .= $section . $separator;
			$index += $length;
		}
		// Remove the last separator character
		$result = rtrim($result, $separator);
		return $result;
	}
}

function production_url($path = '')
{
	return trim('https://sharemybag.co.uk/' . $path);
}


/**
 * DB-014: Convert a semantic shipping icon identifier to HTML markup.
 * The database stores 'delivered', 'in_transit', or 'pending' — NOT raw HTML.
 * This function generates the icon markup at render time.
 *
 * @param  string $status  Semantic identifier from shipping.icon_text
 * @return string          HTML icon markup
 */
function shipping_icon($status)
{
	$map = array(
		'delivered'  => '<i class="ti ti-circle-check text-success fs-5"></i>',
		'in_transit' => '<i class="ti ti-truck text-secondary fs-5"></i>',
		'pending'    => '<i class="ti ti-file-check text-primary fs-5"></i>',
	);
	// Fallback: if old HTML is still stored, render as-is (backward compat)
	return isset($map[$status]) ? $map[$status] : $status;
}


/**
 * Normalize a payment status value for safe comparison.
 * NULL or empty → 'pending', 'canceled' stays 'canceled', others pass through.
 *
 * @param  string|null $status  Raw payment_status from DB
 * @return string               Normalized status string
 */
function payment_status_normalize($status)
{
	$status = strtolower(trim((string) $status));

	if ($status === '') {
		return 'pending';
	}

	if (in_array($status, array('completed', 'complete', 'success', 'paid'), true)) {
		return 'completed';
	}

	if (in_array($status, array('canceled', 'cancelled', 'failed', 'declined'), true)) {
		return 'canceled';
	}

	return 'pending';
}


/**
 * Normalize a payment method value for safe comparison.
 * NULL or empty → 'unknown', others pass through.
 *
 * @param  string|null $method  Raw payment_method from DB
 * @return string               Normalized method string
 */
function payment_method_normalize($method)
{
	if ($method === NULL || $method === '') {
		return 'unknown';
	}

	$method = strtolower(trim((string) $method));

	$map = array(
		'paystack' => 'paystack',
		'stripe' => 'stripe',
		'offline' => 'offline',
		'bank' => 'offline',
		'unknown' => 'unknown',
	);

	return isset($map[$method]) ? $map[$method] : 'unknown';
}


function booking_vat_rate()
{
	// Temporarily suspend VAT on new bookings. Restore 0.075 when approved.
	return 0.0;
}


function booking_payment_requires_vat($payment_method)
{
	return booking_vat_rate() > 0 && payment_method_normalize($payment_method) === 'paystack';
}


function booking_platform_commission_amount($base_total, $traveller_commission, $service_charge = 0, $insurance = 0)
{
	$base_total = (float) $base_total;
	$traveller_commission = (float) $traveller_commission;
	$service_charge = (float) $service_charge;
	$insurance = (float) $insurance;

	return round(max(0, $base_total - $traveller_commission - $service_charge - $insurance), 2);
}


function booking_vat_amount($payment_method, $platform_commission, $service_charge = 0)
{
	if (!booking_payment_requires_vat($payment_method)) {
		return 0.00;
	}

	$vat_base = max(0, (float) $platform_commission + (float) $service_charge);

	return round($vat_base * booking_vat_rate(), 2);
}


function royal_mail_services()
{
	return array(
		'tracked_24' => array('label' => 'Tracked 24', 'promise' => 'Aims for next-day delivery'),
		'special' => array('label' => 'Special Delivery', 'promise' => 'Guaranteed by 1pm the next day'),
	);
}


/* Prices by service and top weight, e.g. ['tracked_24' => [2 => 5.30, 10 => 9.30, 15 => 19.80]]. Empty until the table exists. */
function royal_mail_rates()
{
	$ci = function_exists('get_instance') ? get_instance() : null;
	if (!$ci || !isset($ci->db) || !is_object($ci->db) || !$ci->db->table_exists('royal_mail_rates')) {
		return array();
	}

	$rates = array();
	foreach ($ci->db->order_by('max_kg')->get('royal_mail_rates')->result() as $row) {
		if (isset(royal_mail_services()[$row->service])) {
			$rates[$row->service][(int) $row->max_kg] = round((float) $row->price, 2);
		}
	}

	return $rates;
}


/* What one service costs for these items, or null when it can't carry them. Keep in step with royalMailPrice() in pricing_payout.js. */
function royal_mail_price(array $items, array $bands)
{
	$weight = 0;
	$laptops = 0;
	$small = 0;
	foreach ($items as $item) {
		$type = booking_category_price_type($item['category']);
		$weight += (float) $item['size'];
		if ($type === 'premium_laptop') { $laptops += (float) $item['size']; }
		if ($type === 'premium_small') { $small += (float) $item['size']; }
	}
	if ($weight <= 0) { return null; }

	// A piece counts as 1 KG and a laptop as 2. A laptop, or more than one phone, always starts at the 3-10 KG price.
	$weight += $laptops;
	if ($laptops > 0 || $small > 1) { $weight = max(3, $weight); }

	// Above 15 KG it goes as separate parcels of up to 10 KG.
	if ($weight > 15) {
		return isset($bands[10]) ? round(ceil($weight / 10) * $bands[10], 2) : null;
	}
	foreach ($bands as $max_kg => $price) {
		if ($weight <= $max_kg) { return $price; }
	}

	return null;
}


function royal_mail_label($booking)
{
	$services = royal_mail_services();
	$service = (string) ($booking->royal_mail_service ?? '');

	return isset($services[$service]) ? $services[$service]['label'] : '';
}


function booking_price_breakdown($base_total, $traveller_commission, $service_charge = 0, $insurance = 0, $payment_method = 'unknown', $royal_mail = 0)
{
	$base_total = round((float) $base_total, 2);
	$traveller_commission = round((float) $traveller_commission, 2);
	$service_charge = round((float) $service_charge, 2);
	$insurance = round((float) $insurance, 2);
	// Royal Mail money is passed on, so it is never counted as commission.
	$platform_commission = booking_platform_commission_amount($base_total, $traveller_commission, $service_charge, $insurance + $royal_mail);
	$vat = booking_vat_amount($payment_method, $platform_commission, $service_charge);

	return array(
		'base_total' => $base_total,
		'traveller_commission' => $traveller_commission,
		'platform_commission' => $platform_commission,
		'service_charge' => $service_charge,
		'insurance' => $insurance,
		'vat' => $vat,
		'total_amount' => round($base_total + $vat, 2),
		'vat_applies' => booking_payment_requires_vat($payment_method),
	);
}


function booking_route_key($origin, $destination)
{
	$origin = trim((string) $origin);
	$destination = trim((string) $destination);

	$route_map = array(
		'Nigeria|United Kingdom' => 'ng_uk',
		'United Kingdom|Nigeria' => 'uk_ng',
		'Nigeria|Canada' => 'ng_ca',
		'Canada|Nigeria' => 'ca_ng',
	);

	$key = $origin . '|' . $destination;

	return isset($route_map[$key]) ? $route_map[$key] : 'default';
}


function booking_route_definition($route_key)
{
	$defaults = array(
		'route_key' => $route_key,
		'origin' => 'Nigeria',
		'destination' => 'United Kingdom',
		'currency' => 'GBP',
		'service_charge' => 3.99,
		'normal_rate' => 8.50,
		'special_rate' => 8.50,
		'duty_free_rate' => 0.00,
		'premium_small_rate' => 15.00,
		'premium_laptop_rate' => 20.00,
		'normal_payout_rate' => 5.00,
		'special_payout_rate' => 5.00,
		'premium_small_payout_rate' => 10.00,
		'premium_laptop_payout_rate' => 15.00,
	);

	switch ($route_key) {
		case 'ng_uk':
			return array_merge($defaults, array(
				'origin' => 'Nigeria',
				'destination' => 'United Kingdom',
				'currency' => 'GBP',
				'service_charge' => 3.49,
				'normal_rate' => 9.50,
				'special_rate' => 10.00,
				'premium_small_rate' => 15.00,
				'premium_laptop_rate' => 20.00,
				'normal_payout_rate' => 5.00,
				'special_payout_rate' => 5.00,
				'premium_small_payout_rate' => 10.00,
				'premium_laptop_payout_rate' => 15.00,
			));

		case 'uk_ng':
			return array_merge($defaults, array(
				'origin' => 'United Kingdom',
				'destination' => 'Nigeria',
				'currency' => 'GBP',
				'normal_rate' => 6.50,
				'special_rate' => 6.50,
				'duty_free_rate' => 9.50,
				'premium_small_rate' => 15.00,
				'premium_laptop_rate' => 20.00,
				'normal_payout_rate' => 4.50,
				'special_payout_rate' => 4.50,
				'premium_small_payout_rate' => 10.00,
				'premium_laptop_payout_rate' => 15.00,
			));

		case 'ca_ng':
			return array_merge($defaults, array(
				'origin' => 'Canada',
				'destination' => 'Nigeria',
				'currency' => 'CAD',
				'service_charge' => 6.44,
				'normal_rate' => 17.50,
				'special_rate' => 17.50,
				'duty_free_rate' => 18.50,
				'premium_small_rate' => 36.93,
				'premium_laptop_rate' => 46.16,
				'normal_payout_rate' => 10.00,
				'special_payout_rate' => 10.00,
				'premium_small_payout_rate' => 18.47,
				'premium_laptop_payout_rate' => 27.70,
			));

		case 'ng_ca':
			return array_merge($defaults, array(
				'origin' => 'Nigeria',
				'destination' => 'Canada',
				'currency' => 'CAD',
				'service_charge' => 6.44,
				'normal_rate' => 17.50,
				'special_rate' => 18.50,
				'premium_small_rate' => 36.93,
				'premium_laptop_rate' => 46.16,
				'normal_payout_rate' => 10.00,
				'special_payout_rate' => 10.00,
				'premium_small_payout_rate' => 18.47,
				'premium_laptop_payout_rate' => 27.70,
			));

		default:
			return $defaults;
	}
}


function booking_special_categories()
{
	return array('Fish/Medicine', 'Fish/Meat', 'Medication');
}


function booking_premium_small_categories()
{
	return array('Documents/Electronics', 'Gold', 'Documents/Small Electronics');
}


function booking_premium_laptop_categories()
{
	return array('Laptop');
}


function booking_premium_categories()
{
	return array_merge(booking_premium_small_categories(), booking_premium_laptop_categories());
}


function booking_piece_categories()
{
	return booking_premium_categories();
}


function booking_category_price_type($category)
{
	$category = trim((string) $category);

	if ($category === 'Duty Free') {
		return 'duty_free';
	}

	if (in_array($category, booking_special_categories(), true)) {
		return 'special';
	}

	if (in_array($category, booking_premium_small_categories(), true)) {
		return 'premium_small';
	}

	if (in_array($category, booking_premium_laptop_categories(), true)) {
		return 'premium_laptop';
	}

	return 'normal';
}


function booking_category_label($category)
{
	switch (booking_category_price_type($category)) {
		case 'duty_free':
			return 'Duty Free Shopping';
		case 'special':
			return $category === 'Medication'
				? 'Medication (special)'
				: 'Fish/Meat (special)';
		case 'premium_small':
			return 'Documents/Small Electronics (premium)';
		case 'premium_laptop':
			return 'Laptop (premium)';
		default:
			return 'Normal';
	}
}


function booking_category_unit($category)
{
	return in_array(trim((string) $category), booking_piece_categories(), true) ? 'PC' : 'KG';
}


function booking_category_rate(array $route_pricing, $category)
{
	switch (booking_category_price_type($category)) {
		case 'duty_free':
			return (float) ($route_pricing['duty_free_rate'] > 0 ? $route_pricing['duty_free_rate'] : $route_pricing['normal_rate']);
		case 'special':
			return (float) $route_pricing['special_rate'];
		case 'premium_small':
			return (float) $route_pricing['premium_small_rate'];
		case 'premium_laptop':
			return (float) $route_pricing['premium_laptop_rate'];
		default:
			return (float) $route_pricing['normal_rate'];
	}
}


function booking_category_payout_rate(array $route_pricing, $category)
{
	switch (booking_category_price_type($category)) {
		case 'special':
			return (float) $route_pricing['special_payout_rate'];
		case 'premium_small':
			return (float) $route_pricing['premium_small_payout_rate'];
		case 'premium_laptop':
			return (float) $route_pricing['premium_laptop_payout_rate'];
		default:
			return (float) $route_pricing['normal_payout_rate'];
	}
}


function booking_category_commission_delta(array $route_pricing, $category, $size)
{
	$size = max(0, (float) $size);
	return round(booking_category_payout_rate($route_pricing, $category) * $size, 2);
}


function booking_calculate_traveller_commission(array $route_pricing, $selected_space, $items_json = null)
{
	$selected_space = max(0, (float) $selected_space);

	if (!$items_json) {
		return round((float) $route_pricing['normal_payout_rate'] * $selected_space, 2);
	}

	$items = json_decode($items_json);
	if (!is_array($items)) {
		return 0.00;
	}

	$commission = 0.00;
	foreach ($items as $item) {
		if (!isset($item->category)) {
			continue;
		}

		$item_size = isset($item->size) ? (float) $item->size : 0;
		if ($item_size <= 0) {
			continue;
		}

		$commission += booking_category_commission_delta($route_pricing, $item->category, $item_size);
	}

	return round($commission, 2);
}


function booking_stored_traveller_commission($booking)
{
	return round((float) $booking->traveller_commission, 2);
}


function booking_supported_routes()
{
	return array(
		booking_route_definition('ng_uk'),
		booking_route_definition('uk_ng'),
		booking_route_definition('ng_ca'),
		booking_route_definition('ca_ng'),
	);
}


function booking_route_label($route_key)
{
	$route = booking_route_definition($route_key);
	return $route['origin'] . ' - ' . $route['destination'];
}


function booking_route_definition_map()
{
	static $definitions = null;

	if ($definitions === null) {
		$definitions = array();
		foreach (booking_supported_routes() as $route) {
			$definitions[$route['route_key']] = $route;
		}
	}

	return $definitions;
}


function booking_db_pricing_map()
{
	static $loaded = false;
	static $pricing_map = array();
	static $table_exists = null;

	if ($loaded) {
		return $pricing_map;
	}

	$loaded = true;

	if (!function_exists('get_instance')) {
		return $pricing_map;
	}

	$ci = get_instance();
	if (!$ci || !isset($ci->db) || !is_object($ci->db)) {
		return $pricing_map;
	}

	if ($table_exists === null) {
		try {
			$table_exists = $ci->db->table_exists('pricing_settings');
		} catch (Throwable $e) {
			$table_exists = false;
		} catch (Exception $e) {
			$table_exists = false;
		}
	}

	if (!$table_exists) {
		return $pricing_map;
	}

	if (
		!$ci->db->field_exists('premium_small_rate', 'pricing_settings') ||
		!$ci->db->field_exists('premium_laptop_rate', 'pricing_settings') ||
		!$ci->db->field_exists('premium_small_payout_rate', 'pricing_settings') ||
		!$ci->db->field_exists('premium_laptop_payout_rate', 'pricing_settings')
	) {
		return $pricing_map;
	}

	$ci->db->select('route_key, origin, destination, currency, service_charge, normal_rate, special_rate, duty_free_rate, premium_small_rate, premium_laptop_rate, normal_payout_rate, special_payout_rate, premium_small_payout_rate, premium_laptop_payout_rate');
	$ci->db->from('pricing_settings');
	$ci->db->where('is_active', 1);
	$query = $ci->db->get();

	if (!$query) {
		return $pricing_map;
	}

	foreach ($query->result_array() as $row) {
		$route_key = isset($row['route_key']) ? trim((string) $row['route_key']) : '';
		if ($route_key === '') {
			continue;
		}

		$pricing_map[$route_key] = array(
			'route_key' => $route_key,
			'origin' => (string) $row['origin'],
			'destination' => (string) $row['destination'],
			'currency' => currency_code_normalize($row['currency']),
			'service_charge' => round((float) $row['service_charge'], 2),
			'normal_rate' => round((float) $row['normal_rate'], 2),
			'special_rate' => round((float) $row['special_rate'], 2),
			'duty_free_rate' => round((float) $row['duty_free_rate'], 2),
			'premium_small_rate' => round((float) $row['premium_small_rate'], 2),
			'premium_laptop_rate' => round((float) $row['premium_laptop_rate'], 2),
			'normal_payout_rate' => round((float) $row['normal_payout_rate'], 2),
			'special_payout_rate' => round((float) $row['special_payout_rate'], 2),
			'premium_small_payout_rate' => round((float) $row['premium_small_payout_rate'], 2),
			'premium_laptop_payout_rate' => round((float) $row['premium_laptop_payout_rate'], 2),
		);
	}

	return $pricing_map;
}


function booking_route_pricing($origin, $destination)
{
	$route_key = booking_route_key($origin, $destination);
	$defaults = booking_route_definition($route_key);
	$db_pricing = booking_db_pricing_map();

	if (isset($db_pricing[$route_key])) {
		$pricing = array_merge($defaults, $db_pricing[$route_key]);
		$pricing['premium_rate'] = $pricing['premium_small_rate'];
		$pricing['premium_payout_rate'] = $pricing['premium_small_payout_rate'];
		return $pricing;
	}

	$defaults['premium_rate'] = $defaults['premium_small_rate'];
	$defaults['premium_payout_rate'] = $defaults['premium_small_payout_rate'];
	return $defaults;
}


function booking_route_currency($origin, $destination)
{
	$pricing = booking_route_pricing($origin, $destination);
	return currency_code_normalize($pricing['currency']);
}


function booking_status_normalize($status)
{
	$status = strtolower(trim((string) $status));

	$map = array(
		'' => 'Pending',
		'pending' => 'Pending',
		'booking pending' => 'Pending',
		'approved' => 'Approved',
		'booking approved' => 'Approved',
		'declined' => 'Declined',
		'booking declined' => 'Declined',
		'available' => 'Available',
		'unavailable' => 'Unavailable',
	);

	return isset($map[$status]) ? $map[$status] : 'Pending';
}


function traveller_status_normalize($status)
{
	$status = strtolower(trim((string) $status));

	$map = array(
		'' => 'Pending',
		'pending' => 'Pending',
		'approved' => 'Approved',
		'unapproved' => 'Unapproved',
	);

	return isset($map[$status]) ? $map[$status] : 'Pending';
}


require_once __DIR__ . '/parcel_receipt_helper.php';

function delivery_status_normalize($status)
{
	$status = strtolower(trim((string) $status));

	$map = array(
		'' => 'In Transit',
		'not received' => 'Not Received',
		'pending' => 'In Transit',
		'booking pending' => 'In Transit',
		'shipment created' => 'In Transit',
		'in transit' => 'In Transit',
		'completed' => 'Completed',
		'delivered' => 'Completed',
		'failed delivery' => 'In Transit',
		'cancelled' => 'In Transit',
		'canceled' => 'In Transit',
	);

	return isset($map[$status]) ? $map[$status] : 'In Transit';
}


function shipping_status_normalize($status)
{
	$status = strtolower(trim((string) $status));

	$map = array(
		'' => 'Awaiting Collection',
		'pending' => 'Awaiting Collection',
		'booking pending' => 'Awaiting Collection',
		'shipment created' => 'Awaiting Collection',
		'awaiting collection' => 'Awaiting Collection',
		'in transit' => 'In Transit',
		'completed' => 'Completed',
		'delivered' => 'Completed',
		'failed delivery' => 'Awaiting Collection',
		'cancelled' => 'Awaiting Collection',
		'canceled' => 'Awaiting Collection',
	);

	return isset($map[$status]) ? $map[$status] : 'Awaiting Collection';
}


// Return a SQL expression for an admin-confirmed or historical delivery, without fetching photos.
function join_parcel_confirmations($db, $id)
{
    $columns = [];
    foreach (['delivery_proofs', 'historical_delivery_confirmations'] as $table) {
        if (!$db->table_exists($table)) { continue; }
        $db->join($table, "$table.booking_id = $id", 'left');
        $columns[] = "$table.booking_id";
    }
    return count($columns) > 1 ? 'COALESCE(' . implode(', ', $columns) . ')' : ($columns[0] ?? 'NULL');
}

function shipping_status_label($status, $confirmed = false)
{
    if ($confirmed) { return 'Delivered'; }
    return shipping_status_normalize($status) === 'Awaiting Collection' ? 'Awaiting collection' : 'Collected by courier';
}

function shipping_status_creation_options()
{
    return ['Awaiting Collection', 'In Transit'];
}

function shipping_status_next_options($currentStatus)
{
    return shipping_status_normalize($currentStatus) === 'Awaiting Collection' ? ['In Transit'] : [];
}

function shipping_status_transition_allowed($currentStatus, $nextStatus, $allowSame = false)
{
	$currentStatus = shipping_status_normalize($currentStatus);
	$nextStatus = shipping_status_normalize($nextStatus);

	if ($allowSame && $currentStatus === $nextStatus) {
		return true;
	}

	return in_array($nextStatus, shipping_status_next_options($currentStatus), true);
}


function shipping_status_to_booking_delivery($status)
{
	$map = array(
		'Awaiting Collection' => 'Shipment Created',
		'In Transit' => 'In Transit',
		'Completed' => 'Delivered',
	);

	return $map[shipping_status_normalize($status)];
}


function admin_record_status_pill($status)
{
    $tones = array(
        'parcel not received' => 'warn', 'awaiting collection' => 'warn', 'pending' => 'warn', 'booking pending' => 'warn',
        'collected by courier' => 'info', 'in transit' => 'info', 'approved' => 'ok', 'booking approved' => 'ok',
        'completed' => 'ok', 'delivered' => 'ok', 'available' => 'ok', 'confirmed' => 'ok',
        'declined' => 'bad', 'unapproved' => 'bad', 'booking declined' => 'bad', 'unavailable' => 'bad',
        'canceled' => 'bad', 'cancelled' => 'bad',
    );
    $tone = $tones[strtolower(trim((string) $status))] ?? 'mute';
    return '<span class="smb-pill smb-pill-' . $tone . '">' . html_escape($status) . '</span>';
}


function shipping_status_badge($status)
{
	$status = shipping_status_normalize($status);

	switch ($status) {
		case 'Completed':
			$class = 'badge-success';
			break;
		case 'Awaiting Collection':
			$class = 'badge-warning';
			break;
		case 'In Transit':
		default:
			$class = 'badge-primary';
			break;
	}

	return smb_badge($status, $class);
}


function arrival_lifecycle_badge($status)
{
	$status = trim((string) $status);

	switch ($status) {
		case 'Cleared':
			$class = 'badge-success';
			break;
		case 'Fully Arranged':
			$class = 'badge-primary';
			break;
		case 'Partially Arranged':
			$class = 'badge-warning';
			break;
		case 'Needs Shipping':
		default:
			$status = 'Needs Shipping';
			$class = 'badge-danger';
			break;
	}

	return smb_badge($status, $class);
}


function shipping_courier_options()
{
	return array(
		'DHL',
		'FedEx',
		'UPS',
		'Royal Mail',
		'Evri',
		'DPD',
		'USPS',
		'Canada Post',
		'GIG Logistics',
		'EMS',
		'Bolt',
		'Uber',
		'Other',
	);
}


function smb_badge($text, $class)
{
	return '<span class="badge ' . $class . '"><b>' . html_escape($text) . '</b></span>';
}


function user_verification_badge($status)
{
	switch ((int) $status) {
		case VERIFY_APPROVED:
			return smb_badge('Verified', 'badge-success');
		case VERIFY_PENDING:
			return smb_badge('Pending', 'badge-warning');
		case VERIFY_NONE:
		default:
			return smb_badge('Unverified', 'badge-danger');
	}
}


// An account only becomes active once the user has been approved.
function account_status_badge($status, $verification)
{
	if ((int) $status === 0) {
		return smb_badge('Blocked', 'badge-danger');
	}

	return (int) $verification === VERIFY_APPROVED
		? smb_badge('Active', 'badge-success')
		: smb_badge('Inactive', 'badge-default');
}


function admin_shipping_access_allowed($admin)
{
	if (!$admin) {
		return false;
	}

	$role = is_array($admin)
		? (string) ($admin['role'] ?? '')
		: (string) ($admin->role ?? '');

	if (in_array($role, array('super_admin', 'customer_support'), true)) {
		return true;
	}

	if ($role !== 'traveller_support') {
		return false;
	}

	$hasPermissionField = is_array($admin)
		? array_key_exists('can_manage_shipping', $admin)
		: property_exists($admin, 'can_manage_shipping');

	// Traveller Support requires an explicit account permission.
	if (!$hasPermissionField) {
		return false;
	}

	$permission = is_array($admin)
		? $admin['can_manage_shipping']
		: $admin->can_manage_shipping;

	return (int) $permission === 1;
}


function verification_rejection_reason_options()
{
	return array(
		'id_blurry' => 'ID document is blurry or unclear',
		'selfie_blurry' => 'Selfie is blurry or unclear',
		'face_obstructed' => 'Face is obstructed in the selfie',
		'id_cut_off' => 'ID details are cut off',
		'unsupported_document' => 'Document type is not accepted',
		'expired_id' => 'ID document has expired',
		'proof_of_address_issue' => 'Proof of address is missing or unclear',
		'details_mismatch' => 'Details do not match the profile',
		'invalid_document' => 'Document appears altered or invalid',
		'other' => 'Documents need to be re-uploaded',
	);
}


function verification_rejection_reason_label($reason)
{
	$options = verification_rejection_reason_options();
	$reason = trim((string) $reason);
	return isset($options[$reason]) ? $options[$reason] : $options['other'];
}


function traveller_status_badge($status)
{
	$status = traveller_status_normalize($status);
	$class = ($status === 'Approved') ? 'badge-success' : (($status === 'Unapproved') ? 'badge-danger' : 'badge-warning');
	return smb_badge($status, $class);
}


function delivery_status_badge($status)
{
	$status = delivery_status_normalize($status);
	$class = ($status === 'Completed') ? 'badge-success' : 'badge-primary';
	return smb_badge($status, $class);
}


function currency_code_normalize($currency)
{
	$currency = strtoupper(trim((string) $currency));

	$map = array(
		'' => 'GBP',
		'POU' => 'GBP',
		'POUND' => 'GBP',
		'POUNDS' => 'GBP',
		'GBP' => 'GBP',
		'DOLLARS' => 'CAD',
		'DOLLAR' => 'CAD',
		'CAD' => 'CAD',
		'NAIRA' => 'NGN',
		'NGN' => 'NGN',
	);

	return isset($map[$currency]) ? $map[$currency] : $currency;
}


function currency_db_values($currency)
{
	switch (currency_code_normalize($currency)) {
		case 'CAD':
			return array('CAD', 'DOLLAR', 'DOLLARS');
		case 'NGN':
			return array('NGN', 'NAIRA');
		case 'GBP':
		default:
			return array('GBP', 'POUND', 'POUNDS', '');
	}
}


function currency_symbol($currency)
{
	switch (currency_code_normalize($currency)) {
		case 'CAD':
			return '$';
		case 'NGN':
			return '&#8358;';
		case 'GBP':
		default:
			return '&pound;';
	}
}


function currency_symbol_text($currency)
{
	switch (currency_code_normalize($currency)) {
		case 'CAD':
			return '$';
		case 'NGN':
			return '₦';
		case 'GBP':
		default:
			return '£';
	}
}


function currency_label($currency)
{
	switch (currency_code_normalize($currency)) {
		case 'CAD':
			return 'Canadian Dollar';
		case 'NGN':
			return 'Nigerian Naira';
		case 'GBP':
		default:
			return 'British Pound';
	}
}


/**
 * Build the pre-filled WhatsApp support URL used by completed bookings.
 *
 * The support number can be overridden with SUPPORT_WHATSAPP_NUMBER. Booking
 * details are encoded into the query string rather than rendered as HTML so
 * every caller can apply the escaping appropriate to its own surface.
 *
 * @param array|object $booking
 * @return string
 */
/* The items on a booking, keyed so each one can be chosen. Adding or removing another item doesn't change a key. */
function parcel_item_list($items_json)
{
	$items = array();
	$seen = array();
	foreach (array_filter((array) json_decode((string) $items_json), 'is_object') as $item) {
		$name = trim((string) ($item->item_name ?? '')) ?: 'Item';
		$unit = in_array(strtolower(trim((string) ($item->unit ?? ''))), array('pc', 'pcs', 'piece', 'pieces'), true) ? 'pc' : 'KG';
		$size = (float) ($item->size ?? 0) . ' ' . $unit;
		$hash = substr(md5($name . '|' . ($item->category ?? '') . '|' . $size), 0, 12);
		$seen[$hash] = ($seen[$hash] ?? 0) + 1;
		$items[$hash . '-' . $seen[$hash]] = array('name' => $name, 'size' => $size);
	}
	return $items ?: array('parcel' => array('name' => 'Parcel', 'size' => ''));
}


/* Each item with the photos sent for it. Items since removed from the booking stay, marked as not listed. */
function parcel_items_received($items_json, array $photos)
{
	$items = array();
	foreach (parcel_item_list($items_json) as $key => $item) {
		$items[$key] = $item + array('listed' => true, 'photos' => array());
	}
	$listed = array_keys($items);
	foreach ($photos as $photo) {
		foreach ($photo->items ?? array_fill_keys($listed, array()) as $key => $item) {
			if (!isset($items[$key])) { $items[$key] = $item + array('listed' => false, 'photos' => array()); }
			$items[$key]['photos'][] = $photo;
		}
	}
	return $items;
}


function parcel_received_count(array $photos)
{
	return count($photos) . (count($photos) === 1 ? ' parcel' : ' parcels') . ' received';
}


/* "2 parcels received · 22 Dec, 24 Dec", or empty when nothing has come in. */
function parcel_received_text(array $photos)
{
	if (!$photos) { return ''; }
	$dates = array_map(static function ($photo) { return date('j M', strtotime($photo->received_at)); }, $photos);
	return parcel_received_count($photos) . ' · ' . implode(', ', array_unique($dates));
}


/* The Parcel photo column: every photo by item, then the link. Customer Support sees no photos. */
function parcel_photo_cell_html($booking, $handover, array $photos, $traveller, $is_support)
{
    if (parcel_not_received($booking)) { return '<span class="smb-pill smb-pill-warn">Parcel Not Received</span>'; }
	$reference = $booking->tracking_id ?: '#' . $booking->id;
	$html = '';
	if ($photos) {
		$waiting = array();
		foreach (parcel_items_received($booking->items, $photos) as $item) {
			if (!$item['photos']) { $waiting[] = $item['name']; continue; }
			$html .= '<div class="smb-received"><b>' . html_escape($item['name']) . '</b><span class="smb-pill smb-pill-ok">' . parcel_received_count($item['photos']) . '</span><div class="smb-received-photos">';
			foreach ($item['photos'] as $photo) {
				$url = $is_support ? '' : html_escape(smb_protected_file('parcel_photos', $photo->photo));
				$html .= '<span>' . ($url !== '' ? '<a class="smb-parcel-photo" href="' . $url . '" target="_blank" rel="noopener" title="Open photo"><img src="' . $url . '" alt="' . html_escape($item['name'] . ', parcel ' . $reference) . '" loading="lazy"></a>' : '')
					. '<span class="smb-sub">' . date('jS M, g:i A', strtotime($photo->received_at)) . '</span></span>';
			}
			$html .= '</div></div>';
		}
		if ($waiting) { $html .= '<span class="smb-sub">Waiting for: ' . html_escape(implode(', ', $waiting)) . '</span>'; }
	} elseif ($handover && !(int) $handover->photo_required) {
		return '<span class="smb-na">Not needed</span>';
	}

	if (payment_status_normalize($booking->payment_status) === 'completed' && $handover && $handover->token && empty($booking->shipping_record_id)) {
		$link = base_url('parcel-photo/' . $handover->token);
		$whatsapp = parcel_photo_whatsapp_url($traveller->phone ?? '', $traveller->fullname ?? '', $reference, $link);
		$html .= '<div class="smb-photo-link">'
			. ($whatsapp !== '' ? '<a class="btn btn-default btn-sm smb-whatsapp" href="' . html_escape($whatsapp) . '" target="_blank" rel="noopener"><i class="lab la-whatsapp" aria-hidden="true"></i> WhatsApp</a>' : '')
			. '<button type="button" class="btn btn-default btn-sm clipboard_copy smb-copy-link" data-clipboard-text="' . $link . '"><i class="las la-link" aria-hidden="true"></i> <span>Copy link</span></button></div>';
	}
	return $html !== '' ? '<div class="smb-photo-cell" data-photos="' . count($photos) . '">' . $html . '</div>' : '—';
}


/* Opens the traveller's WhatsApp chat with the photo link already typed. Empty when the number can't be used. */
function parcel_photo_whatsapp_url($phone, $name, $reference, $link)
{
	$number = split_phone_number($phone);
	// WhatsApp needs the country code without the leading 0 of the local number, e.g. +44 07... becomes 447...
	$digits = phone_number_digits($number['country_code']) . ltrim($number['local_number'], '0');
	if (preg_match('/^\s*0(?!0)/', (string) $phone) || strlen($digits) < 10 || strlen($digits) > 15) {
		return '';
	}

	$first_name = strtok(trim((string) $name), ' ');
	$message = 'Hi' . ($first_name ? ' ' . $first_name : '') . ",\n\nPlease take a photo of each parcel you receive for booking " . $reference
		. " to confirm you have it with you. Open this link on your phone:\n" . $link . "\n\nUse the same link each time another parcel arrives.\n\nThank you,\n" . business_name;
	return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
}


function booking_support_whatsapp_url($booking)
{
	$details = is_object($booking) ? get_object_vars($booking) : (array) $booking;
	$value = function ($key, $fallback = '') use ($details) {
		return isset($details[$key]) && $details[$key] !== null
			? trim((string) $details[$key])
			: $fallback;
	};

	$support_number = isset($_ENV['SUPPORT_WHATSAPP_NUMBER'])
		? (string) $_ENV['SUPPORT_WHATSAPP_NUMBER']
		: (defined('business_phone_number') ? business_phone_number : '');
	$support_number = preg_replace('/\D+/', '', $support_number);

	if ($support_number === '') {
		return '';
	}

	$reference = $value('tracking_id');
	$customer = $value('user_fullname', $value('customer_name'));
	$traveller = $value('traveller_name');
	$origin = $value('traveller_current_state', $value('traveller_departure_state'));
	$destination = $value('traveller_destination', $value('traveller_arrival_state'));
	$total_amount = $value('total_amount');
	$currency = $value('currency_code', $value('currency'));

	if (in_array($currency, array('£', '$', '₦'), true)) {
		$currency_symbol = $currency;
	} else {
		$currency_symbol = currency_symbol_text($currency);
	}

	$lines = array('Hi, I need help with this booking.');
	if ($reference !== '') {
		$lines[] = 'Booking reference: ' . $reference;
	}
	if ($customer !== '') {
		$lines[] = 'Customer: ' . $customer;
	}
	if ($traveller !== '') {
		$lines[] = 'Traveller: ' . $traveller;
	}
	if ($origin !== '' || $destination !== '') {
		$lines[] = 'Route: ' . trim($origin . ($origin !== '' && $destination !== '' ? ' to ' : '') . $destination);
	}
	if ($total_amount !== '' && is_numeric($total_amount)) {
		$lines[] = 'Amount: ' . $currency_symbol . number_format((float) $total_amount, 2);
	}

	return 'https://wa.me/' . $support_number . '?text=' . rawurlencode(implode("\n", $lines));
}


/**
 * Apply a soft-delete filter to the current query builder instance.
 *
 * @param object      $db     CodeIgniter query builder / DB instance
 * @param string|null $table  Optional table name or alias for qualified column
 * @return object
 */
function ci_where_not_deleted($db, $table = NULL)
{
	static $soft_delete_support = array();

	$cache_key = $table ?: '__default__';
	if (!array_key_exists($cache_key, $soft_delete_support)) {
		$lookup_table = $table;

		if ($lookup_table !== NULL && strpos($lookup_table, '.') !== FALSE) {
			$parts = explode('.', $lookup_table);
			$lookup_table = end($parts);
		}

		if ($lookup_table !== NULL && stripos($lookup_table, ' as ') !== FALSE) {
			$parts = preg_split('/\s+as\s+/i', $lookup_table);
			$lookup_table = $parts[0];
		}

		if ($lookup_table !== NULL && preg_match('/\s+/', $lookup_table)) {
			$parts = preg_split('/\s+/', trim($lookup_table));
			$lookup_table = $parts[0];
		}

		try {
			$fields = $lookup_table ? $db->list_fields($lookup_table) : array();
			$soft_delete_support[$cache_key] = in_array('deleted_at', $fields, true);
		} catch (Throwable $e) {
			$soft_delete_support[$cache_key] = false;
		} catch (Exception $e) {
			$soft_delete_support[$cache_key] = false;
		}
	}

	if (!$soft_delete_support[$cache_key]) {
		return $db;
	}

	$column = $table ? $table . '.deleted_at' : 'deleted_at';
	$db->where($column . ' IS NULL', NULL, FALSE);
	return $db;
}

/* A country name with its flag, for admin tables. Unknown names show the name alone. */
function smb_country($country)
{
	$country = trim((string) $country);
	if ($country === '') {
		return '';
	}
	static $flags = null;
	if ($flags === null) {
		$flags = array();
		foreach (country_codes() as $name => $data) {
			$flags[mb_strtolower($name)] = $data['flag'] ?? '';
		}
		$flags['uk'] = 'cf-gb';
		$flags['usa'] = 'cf-us';
	}
	$flag = $flags[mb_strtolower($country)] ?? '';
	$icon = preg_match('/^cf-[a-z]{2}$/', $flag) ? '<i class="cf-16 ' . $flag . '" aria-hidden="true"></i>' : '';
	return '<span class="smb-country">' . $icon . html_escape($country) . '</span>';
}

/* Social platform icon and handle for admin tables. */
function smb_social($platform, $handle)
{
	$handle = trim((string) $handle);
	if ($handle === '') {
		return '';
	}
	$platform = mb_strtolower(trim((string) $platform));
	$icons = array('facebook' => array('lab la-facebook', 'Facebook'), 'instagram' => array('lab la-instagram', 'Instagram'), 'twitter' => array('lab la-twitter', 'X (Twitter)'), 'x' => array('lab la-twitter', 'X (Twitter)'));
	list($icon, $label) = $icons[$platform] ?? array('las la-at', $platform !== '' ? ucfirst($platform) : 'Social');
	return '<span class="smb-social"><i class="' . $icon . '" aria-hidden="true" title="' . html_escape($label) . '"></i><span class="sr-only">' . html_escape($label) . ' </span>' . html_escape($handle) . '</span>';
}

/* One contact detail with a small icon, for admin table cells. $kind: email, phone, address. */
function smb_contact($kind, $value)
{
	$value = trim((string) $value);
	if ($value === '') {
		return '';
	}
	$icons = array('email' => array('la-envelope', 'Email'), 'phone' => array('la-phone', 'Phone'), 'address' => array('la-map-marker', 'Address'), 'route' => array('la-plane', 'Route'), 'date' => array('la-calendar', 'Date'));
	list($icon, $label) = $icons[$kind] ?? array('la-info-circle', '');
	return '<span class="smb-sub smb-cl"><i class="las ' . $icon . '" aria-hidden="true" title="' . $label . '"></i><span>' . html_escape($value) . '</span></span>';
}

/* URL of a protected upload (selfie, id_cards, utility) served by Secure_file, or '' when the file is missing. */
function smb_protected_file($type, $name)
{
	$name = (string) $name;
	if ($name === '' || basename($name) !== $name || !is_file(FCPATH . 'assets/' . $type . '/' . $name)) {
		return '';
	}
	return base_url('file/' . $type . '/' . rawurlencode($name));
}
