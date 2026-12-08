export type ExternalInjuryLocation = {
    label: string;
    side: 'left' | 'right' | 'unspecified';
    points: Array<{ x: number; y: number }>;
};

export type ExternalInjuryDetail = {
    area: 'Head' | 'Face' | 'Arm' | 'Leg';
    image: string;
    width: number;
    height: number;
    viewBox: string;
    part: string | null;
    points: Array<{ x: number; y: number }>;
};

const regions = [
    { label: 'Head', pattern: /\b(head|headache|skull|scalp)\b/i, left: [67, 44], right: [53, 44] },
    { label: 'Eye', pattern: /\b(eye|eyes)\b/i, left: [67, 49], right: [53, 49] },
    { label: 'Ear', pattern: /\b(ear|ears)\b/i, left: [80, 50], right: [40, 50] },
    { label: 'Nose', pattern: /\b(nose|nostril|nostrils)\b/i, left: [60, 55], right: [60, 55] },
    { label: 'Shoulder', pattern: /\b(shoulder|shoulders)\b/i, left: [89, 96], right: [31, 96] },
    { label: 'Arm', pattern: /\b(arm|arms|elbow|elbows|forearm|forearms)\b/i, left: [100, 146], right: [20, 146] },
    { label: 'Hand', pattern: /\b(hand|hands|wrist|wrists|finger|fingers)\b/i, left: [107, 196], right: [13, 196] },
    { label: 'Chest', pattern: /\b(chest|ribs|rib)\b/i, left: [73, 130], right: [47, 130] },
    { label: 'Abdomen', pattern: /\b(abdomen|stomach|belly)\b/i, left: [70, 178], right: [50, 178] },
    { label: 'Hip', pattern: /\b(hip|hips|pelvis)\b/i, left: [76, 214], right: [44, 214] },
    { label: 'Leg', pattern: /\b(leg|legs|thigh|thighs|calf|calves|shin|shins)\b/i, left: [76, 257], right: [44, 257] },
    { label: 'Knee', pattern: /\b(knee|knees)\b/i, left: [77, 284], right: [43, 284] },
    { label: 'Foot', pattern: /\b(foot|feet|ankle|ankles|toe|toes)\b/i, left: [82, 333], right: [38, 333] },
] as const;

const traumaLanguage = /\b(broken|broke|fractur(?:e|ed)|bleed(?:ing|s)?|bloody|cut|cuts|wound(?:ed)?|burn(?:ed|t|ing)?|bruis(?:e|ed)|injur(?:y|ed)|stab(?:bed)?|shot|gunshot|punctur(?:e|ed)|amputat(?:ed|ion)|severed|dislocat(?:ed|ion)|sprain(?:ed)?|hit|struck|crush(?:ed)?)\b/i;
const localizedPainLanguage = /\b(hurt(?:s|ing)?|pain(?:ful)?|ach(?:e|es|ing)|sore(?:ness)?)\b/i;
const visiblePainRegions = new Set(['Head', 'Eye', 'Ear', 'Nose', 'Shoulder', 'Arm', 'Hand', 'Chest', 'Hip', 'Leg', 'Knee', 'Foot']);

export function externalInjuryLocation(concern: string): ExternalInjuryLocation | null {
    const matches = regions.filter((region) => region.pattern.test(concern));
    if (matches.length !== 1) return null;

    const region = matches[0];
    if (!traumaLanguage.test(concern) && !((localizedPainLanguage.test(concern) || /\bheadache\b/i.test(concern)) && visiblePainRegions.has(region.label))) return null;
    const left = /\bleft\b/i.test(concern);
    const right = /\bright\b/i.test(concern);
    const side = left !== right ? (left ? 'left' : 'right') : 'unspecified';
    const points = side === 'left'
        ? [region.left]
        : side === 'right'
          ? [region.right]
          : region.label === 'Chest'
            ? [[60, 130]]
          : region.left[0] === region.right[0] && region.left[1] === region.right[1]
            ? [region.left]
            : [region.left, region.right];

    return {
        label: `${side === 'unspecified' ? '' : `${side === 'left' ? 'Left' : 'Right'} `}${region.label}`,
        side,
        points: points.map(([x, y]) => ({ x, y })),
    };
}

export function externalInjuryDetail(concern: string): ExternalInjuryDetail | null {
    const location = externalInjuryLocation(concern);
    if (!location) return null;

    const area = location.label.replace(/^(Left|Right) /, '');
    if (area === 'Head' && location.side !== 'unspecified') {
        return {
            area: 'Face',
            image: '/images/face-detail-reference.jpg',
            width: 284,
            height: 350,
            viewBox: '0 0 142 175',
            part: `${location.side === 'left' ? 'Left' : 'Right'} side of head`,
            points: [{ x: location.side === 'left' ? 105 : 20, y: 52 }],
        };
    }
    if (['Eye', 'Ear', 'Nose'].includes(area)) {
        const facePoints = area === 'Eye'
            ? [{ x: 85, y: 74 }, { x: 40, y: 74 }]
            : area === 'Ear'
              ? [{ x: 113, y: 86 }, { x: 13, y: 86 }]
              : [{ x: 63, y: 98 }];
        const points = location.side === 'unspecified' || area === 'Nose'
            ? facePoints
            : [facePoints[location.side === 'left' ? 0 : 1]];

        return {
            area: 'Face',
            image: '/images/face-detail-reference.jpg',
            width: 284,
            height: 350,
            viewBox: '0 0 142 175',
            part: area,
            points,
        };
    }

    const details = {
        Head: {
            image: '/images/head-profile-reference.jpg', width: 550, height: 712, viewBox: '0 0 550 712',
            parts: [
                { label: 'Top of head', pattern: /\btop\b/i, point: { x: 260, y: 79 } },
                { label: 'Back of head', pattern: /\bback\b/i, point: { x: 65, y: 253 } },
                { label: 'Front of head', pattern: /\b(front|forehead)\b/i, point: { x: 443, y: 190 } },
                { label: 'Scalp', pattern: /\bscalp\b/i, point: { x: 248, y: 100 } },
            ],
        },
        Arm: {
            image: '/images/arm-detail-reference.jpg', width: 675, height: 1200, viewBox: '0 0 675 1200',
            parts: [
                { label: 'Finger', pattern: /\bfingers?\b/i, point: { x: 315, y: 1100 } },
                { label: 'Hand', pattern: /\bhands?\b/i, point: { x: 306, y: 1020 } },
                { label: 'Wrist', pattern: /\bwrists?\b/i, point: { x: 310, y: 905 } },
                { label: 'Elbow', pattern: /\belbows?\b/i, point: { x: 317, y: 435 } },
                { label: 'Forearm', pattern: /\bforearms?\b/i, point: { x: 325, y: 680 } },
                { label: 'Shoulder', pattern: /\bshoulders?\b/i, point: { x: 307, y: 155 } },
            ],
        },
        Leg: {
            image: '/images/leg-detail-reference.jpg', width: 612, height: 612, viewBox: '0 0 612 612',
            parts: [
                { label: 'Toe', pattern: /\btoes?\b/i, point: { x: 410, y: 526 } },
                { label: 'Foot', pattern: /\b(feet|foot)\b/i, point: { x: 410, y: 505 } },
                { label: 'Ankle', pattern: /\bankles?\b/i, point: { x: 415, y: 470 } },
                { label: 'Knee', pattern: /\bknees?\b/i, point: { x: 411, y: 270 } },
                { label: 'Calf', pattern: /\b(?:calves|calf)\b/i, point: { x: 420, y: 360 } },
                { label: 'Shin', pattern: /\bshins?\b/i, point: { x: 405, y: 365 } },
                { label: 'Thigh', pattern: /\bthighs?\b/i, point: { x: 410, y: 160 } },
            ],
        },
    } as const;

    const group = area === 'Head' ? 'Head'
        : ['Shoulder', 'Arm', 'Hand'].includes(area) ? 'Arm'
        : ['Leg', 'Knee', 'Foot'].includes(area) ? 'Leg'
        : null;
    if (!group) return null;

    const detail = details[group];
    const matchedParts = detail.parts.filter((part) => part.pattern.test(concern));
    const part = matchedParts.length === 1 ? matchedParts[0] : null;

    return {
        area: group,
        image: detail.image,
        width: detail.width,
        height: detail.height,
        viewBox: detail.viewBox,
        part: part?.label ?? null,
        points: part ? [part.point] : [],
    };
}
