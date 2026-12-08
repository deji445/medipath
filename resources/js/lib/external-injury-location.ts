export type ExternalInjuryLocation = {
    label: string;
    side: 'left' | 'right' | 'unspecified';
    points: Array<{ x: number; y: number }>;
};

const regions = [
    { label: 'Head', pattern: /\b(head|skull|scalp)\b/i, left: [67, 44], right: [53, 44] },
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
const visiblePainRegions = new Set(['Eye', 'Ear', 'Nose', 'Shoulder', 'Arm', 'Hand', 'Hip', 'Leg', 'Knee', 'Foot']);

export function externalInjuryLocation(concern: string): ExternalInjuryLocation | null {
    const matches = regions.filter((region) => region.pattern.test(concern));
    if (matches.length !== 1) return null;

    const region = matches[0];
    if (!traumaLanguage.test(concern) && !(localizedPainLanguage.test(concern) && visiblePainRegions.has(region.label))) return null;
    const left = /\bleft\b/i.test(concern);
    const right = /\bright\b/i.test(concern);
    const side = left !== right ? (left ? 'left' : 'right') : 'unspecified';
    const points = side === 'left'
        ? [region.left]
        : side === 'right'
          ? [region.right]
          : region.left[0] === region.right[0] && region.left[1] === region.right[1]
            ? [region.left]
            : [region.left, region.right];

    return {
        label: `${side === 'unspecified' ? '' : `${side === 'left' ? 'Left' : 'Right'} `}${region.label}`,
        side,
        points: points.map(([x, y]) => ({ x, y })),
    };
}
