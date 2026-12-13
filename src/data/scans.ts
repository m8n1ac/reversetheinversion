/**
 * Scans of key documents shown near the top of an entry, keyed by entry number.
 * Every scan is a public-domain US government work, served from Wikimedia Commons;
 * `page` is the Commons file page that records its source and licence.
 */
export interface Scan {
  src: string;
  width: number;
  height: number;
  alt: string;
  caption: string;
  credit: string;
  page: string;
}

export const SCANS: Record<number, Scan> = {
  16: {
    src: 'https://upload.wikimedia.org/wikipedia/commons/7/79/McCollum_memo_Page1.png',
    width: 496,
    height: 773,
    alt: 'First page of the typed McCollum memorandum of October 7, 1940',
    caption: 'First page of the memorandum Lieutenant Commander Arthur McCollum of the Office of Naval Intelligence wrote on October 7, 1940.',
    credit: 'US government work, public domain. Scan via Wikimedia Commons.',
    page: 'https://commons.wikimedia.org/wiki/File:McCollum_memo_Page1.png',
  },
  20: {
    src: 'https://thumb.wikimedia.org/wikipedia/commons/thumb/8/8e/Tonkin_Gulf_incident_track_chart_of_alleged_attacks_on_4_August_1964.png/960px-Tonkin_Gulf_incident_track_chart_of_alleged_attacks_on_4_August_1964.png',
    width: 960,
    height: 1355,
    alt: 'Navy track chart of the destroyers Maddox and Turner Joy on the night of August 4, 1964',
    caption: 'US Navy track chart of the reported attacks on the night of August 4, 1964, prepared for the Navy’s official history of the war (1986).',
    credit: 'US Navy photo NH 96351, Naval History and Heritage Command. Public domain, via Wikimedia Commons.',
    page: 'https://commons.wikimedia.org/wiki/File:Tonkin_Gulf_incident_track_chart_of_alleged_attacks_on_4_August_1964.png',
  },
  21: {
    src: 'https://thumb.wikimedia.org/wikipedia/commons/thumb/a/a1/Operation_Northwoods_document_-_%22Justification_for_U.S._Military_Intervention_in_Cuba%22_memorandum.pdf/page1-960px-Operation_Northwoods_document_-_%22Justification_for_U.S._Military_Intervention_in_Cuba%22_memorandum.pdf.jpg',
    width: 960,
    height: 1236,
    alt: 'First page of the Joint Chiefs memorandum "Justification for US Military Intervention in Cuba"',
    caption: 'First page of the Joint Chiefs of Staff memorandum to Secretary of Defense McNamara, March 13, 1962.',
    credit: 'Joint Chiefs of Staff, public domain. Released by the National Security Archive; scan via Wikimedia Commons.',
    page: 'https://commons.wikimedia.org/wiki/File:Operation_Northwoods_document_-_%22Justification_for_U.S._Military_Intervention_in_Cuba%22_memorandum.pdf',
  },
};
