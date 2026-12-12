/**
 * Canonical episode registry — single source of truth for slugs, titles,
 * and card copy. Homepage cards and EpisodeLayout prev/next both read this.
 * Episode pages live at /episode/<slug>.
 *
 * This registry supports the Reverse the Inversion archive, a structured set
 * of alternative historical account entries.
 */
export interface EpisodeMeta {
  n: number;
  slug: string;
  title: string;
  topic: string;
  blurb: string;
  /** First and last year of the documented events, for the timeline */
  years: [number, number];
}

export const EPISODES: EpisodeMeta[] = [
  { n: 1,  slug: '01-christian-zionism', years: [1909, 1948],      title: 'Christian Zionism and the Scofield Reference Bible', topic: 'Christian Zionism / Dispensationalism',
    blurb: 'An examination of how marginal annotations in a 1909 study Bible established an eschatological framework with lasting influence on American foreign policy orientations.' },
  { n: 2,  slug: '02-globe-flat-earth', years: [1959, 1972],       title: 'The Shape of the Earth and the Moon Landings', topic: 'Globe Model / Flat Earth / NASA',
    blurb: 'A presentation of the primary visual, geometric, and institutional evidence cited against the standard spherical Earth and lunar landing narratives.' },
  { n: 3,  slug: '03-federal-reserve', years: [1910, 1913],        title: 'The Federal Reserve and the Jekyll Island Meeting', topic: 'Jekyll Island / Central Banking / Fiat Currency',
    blurb: 'Documentation of the 1910 secret meeting that produced the framework for the Federal Reserve Act and the implications for monetary sovereignty.' },
  { n: 4,  slug: '04-ww1-ww2', years: [1914, 1945],                title: 'The Financing of the World Wars', topic: 'WWI & WWII / International Finance',
    blurb: 'An analysis of the documented financial networks and interests that preceded, funded, and profited from the two world wars.' },
  { n: 5,  slug: '05-911', years: [2001, 2001],          title: 'September 11 and the Patriot Act', topic: '9/11 / Structural Evidence / Surveillance Legislation',
    blurb: 'A review of the physical evidence regarding the World Trade Center collapses and the rapid passage of expansive domestic security legislation.' },
  { n: 6,  slug: '06-jfk', years: [1963, 1963],          title: 'The Assassination of President Kennedy', topic: 'JFK / Executive Order 11110 / Warren Commission',
    blurb: 'A reconstruction of the events in Dallas drawing on executive orders, ballistics disputes, and subsequent official reviews.' },
  { n: 7,  slug: '07-october-7', years: [2023, 2023],    title: 'October 7 and the Stand-Down Evidence', topic: 'October 7 / Border Security / Regional Funding',
    blurb: 'A timeline and documentary analysis of the October 7, 2023 events and the preceding intelligence and funding arrangements.' },
  { n: 8,  slug: '08-epstein', years: [2008, 2019],      title: 'The Epstein Network and Institutional Protection', topic: 'Epstein / Blackmail / Intelligence Connections',
    blurb: 'A compilation of the documented flight logs, facility failures, and absence of client accountability surrounding the Epstein operation.' },
  { n: 9,  slug: '09-nasa', years: [1969, 1972],         title: 'NASA, the Moon, and the Absence of Direct Evidence', topic: 'Moon Landings / Artemis / Visual and Technical Analysis',
    blurb: 'A forensic examination of publicly released imagery, telemetry, and engineering claims surrounding lunar missions and ongoing programs.' },
  { n: 10, slug: '10-contra-mlk', years: [1968, 1989],   title: 'State Operations: The Contras and the King Assassination', topic: 'Contra Wars / CIA Drug Networks / MLK Assassination',
    blurb: 'Primary government documents and civil court findings regarding Contra supply lines and the 1968 assassination of Dr. Martin Luther King Jr.' },
  { n: 11, slug: '11-tunnels-dumbs', years: [1972, 1972], title: 'Underground Infrastructure and Deep Facilities', topic: 'DUMBs / Tunnel Networks / Continuity of Government',
    blurb: 'A survey of documented and anomalous underground construction programs, seismic data, and major infrastructure projects beneath public facilities.' },
  { n: 12, slug: '12-tartaria', years: [1893, 1943],     title: 'Tartaria, Mud Floods, and Suppressed Technologies', topic: 'Tartaria / Architectural Anomalies / Free Energy / Tesla',
    blurb: 'An examination of 19th-century architectural records, urban elevation changes, and the documented career and suppression of advanced energy research.' },
  { n: 13, slug: '13-calendar', years: [1582, 1928],     title: 'The 13-Month Calendar and the Gregorian Reform', topic: 'Calendar Reform / Timekeeping / Institutional Control',
    blurb: 'The history of the International Fixed Calendar proposal, its actual implementation by major institutions, and the political economy of time measurement.' },
  { n: 14, slug: '14-mockingbird', years: [1947, 1976],  title: 'Operation Mockingbird and the Purchase of the Press', topic: 'Operation Mockingbird / Church Committee / Media Assets',
    blurb: 'The documented placement of intelligence assets inside major news organizations, the 1975 congressional record, and the structures that outlived the program.' },
  { n: 15, slug: '15-fluoride', years: [1939, 1950],     title: 'Fluoridation and the Aluminum Industry', topic: 'Water Fluoridation / Industrial Waste / Public Health Policy',
    blurb: 'The industrial origin of fluoride compounds, the funding behind the research that reclassified them, and the economics of disposal as public health.' },
  { n: 16, slug: '16-pearl-harbor', years: [1940, 1941], title: 'Pearl Harbor and the Foreknowledge Record', topic: 'Pearl Harbor / McCollum Memo / Signals Intelligence',
    blurb: 'The 1940 eight-point provocation memo, the state of Japanese code-breaking before December 7, and the disposition of the Pacific fleet that morning.' },
  { n: 17, slug: '17-weather', years: [1967, 1977],      title: 'Weather Modification as Declared Policy', topic: 'Operation Popeye / ENMOD / Cloud Seeding',
    blurb: 'The admitted military weather program over Southeast Asia, the treaty written in response to it, and the state-funded seeding operations running today.' },
  { n: 18, slug: '18-mkultra', years: [1953, 1977],      title: 'MKUltra and the Ownership of the Mind', topic: 'MKUltra / Human Experimentation / Destroyed Records',
    blurb: 'Two decades of unconsented experimentation across universities, hospitals, and prisons — and the 1973 order to destroy the files before review.' },
  { n: 19, slug: '19-paperclip', years: [1945, 1959],    title: 'Operation Paperclip and the Imported Architecture', topic: 'Operation Paperclip / Gehlen Organization / Postwar Science',
    blurb: 'The sanitized immigration of over 1,600 German scientists and intelligence officers, and their placement at the head of American aerospace and intelligence.' },
  { n: 20, slug: '20-tonkin', years: [1964, 1964],       title: 'The Gulf of Tonkin and the Second Attack', topic: 'Gulf of Tonkin / NSA Declassification / War Authorization',
    blurb: 'The August 1964 incident that did not occur, the NSA history conceding it, and the resolution that had been drafted months in advance.' },
  { n: 21, slug: '21-operation-northwoods', years: [1962, 1962], title: 'Operation Northwoods and the Manufactured Pretext', topic: 'Operation Northwoods / Joint Chiefs / Cuba',
    blurb: 'The 1962 Joint Chiefs memorandum proposing staged attacks to justify war with Cuba, the civilian refusal, and the thirty-five years it stayed classified.' },
  { n: 22, slug: '22-cointelpro', years: [1956, 1971],           title: 'COINTELPRO and the Burglary That Exposed It', topic: 'COINTELPRO / FBI / Church Committee',
    blurb: 'Fifteen years of FBI covert action against lawful political groups, and the 1971 break-in that ended it before any oversight body did.' },
  { n: 23, slug: '23-iraq-wmd-curveball', years: [2002, 2003],   title: 'Iraq WMD and the Curveball Source', topic: 'Iraq War / Curveball / Downing Street Memo',
    blurb: 'How a single unvetted defector and a policy already decided became the public case for the 2003 invasion, by the findings of two official reviews.' },
  { n: 24, slug: '24-tuskegee-study', years: [1932, 1972],       title: 'The Tuskegee Study', topic: 'Public Health Service / Human Experimentation / Consent',
    blurb: 'Forty years of observing untreated syphilis in Black men in Macon County, Alabama, who were never told, and the outsiders who finally stopped it.' },
  { n: 25, slug: '25-gladio-stay-behind', years: [1956, 1990],   title: 'Operation Gladio and the Armies That Stayed Behind', topic: 'Gladio / NATO Stay-Behind / Strategy of Tension',
    blurb: 'Clandestine armed networks kept hidden from Western European parliaments for four decades, and the inquiries that stopped at the alliance door.' },
  { n: 26, slug: '26-business-plot', years: [1933, 1934],        title: 'The Business Plot and the General Who Refused', topic: 'Smedley Butler / McCormack-Dickstein Committee / 1934',
    blurb: 'A retired Marine general testified that he was recruited to lead veterans on Washington. Congress verified his account, and no one was charged.' },
  { n: 27, slug: '27-human-radiation-experiments', years: [1945, 1974], title: 'Human Radiation Experiments and Project Sunshine', topic: 'Plutonium Injections / Atomic Energy Commission / Project Sunshine',
    blurb: 'Plutonium injected into hospital patients and bone collected from the dead, many of them infants, documented by the government decades later.' },
  { n: 28, slug: '28-sugar-and-the-guidelines', years: [1965, 1977], title: 'Sugar and the Dietary Guidelines', topic: 'Sugar Research Foundation / Dietary Fat / Industry-Funded Science',
    blurb: 'Internal industry documents show a trade foundation paying for the review that steered blame from sugar to fat, and ending a study that pointed the other way.' },
  { n: 29, slug: '29-operation-ajax-iran-1953', years: [1951, 1953], title: 'Operation Ajax and the Coup in Iran', topic: 'Iran 1953 / CIA / Anglo-Iranian Oil',
    blurb: 'The 1953 overthrow of Iran\'s elected prime minister, the oil behind it, and an official history that omitted the coup for sixty years.' },
  { n: 30, slug: '30-uap-disclosure', years: [2004, 2023],       title: 'UAP Disclosure and the Sworn Record', topic: 'AATIP / AARO / Congressional Testimony',
    blurb: 'What the government has admitted about unidentified aerial phenomena, what a former intelligence officer swore before Congress, and what the Pentagon denies.' },
];

export const episodeBySlug = (slug: string) => EPISODES.find((e) => e.slug === slug);
export const episodeByNumber = (n: number) => EPISODES.find((e) => e.n === n);
