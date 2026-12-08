export type ExternalInjuryLocation = {
    label: string;
    side: 'left' | 'right' | 'unspecified';
    points: Array<{ x: number; y: number }>;
};

const regions = [
    { label: 'Head', pattern: /\b(head|skull|scalp)\b/i, left: [65, 24], right: [55, 24] },
    { label: 'Eye', pattern: /\b(eye|eyes)\b/i, left: [66, 29], right: [54, 29] },
    { label: 'Ear', pattern: /\b(ear|ears)\b/i, left: [78, 29], right: [42, 29] },
    { label: 'Nose', pattern: /\b(nose|nostril|nostrils)\b/i, left: [60, 34], right: [60, 34] },
    { label: 'Shoulder', pattern: /\b(shoulder|shoulders)\b/i, left: [83, 65], right: [37, 65] },
    { label: 'Arm', pattern: /\b(arm|arms|elbow|elbows|forearm|forearms)\b/i, left: [98, 110], right: [22, 110] },
    { label: 'Hand', pattern: /\b(hand|hands|wrist|wrists|finger|fingers)\b/i, left: [106, 149], right: [14, 149] },
    { label: 'Chest', pattern: /\b(chest|ribs|rib)\b/i, left: [71, 91], right: [49, 91] },
    { label: 'Abdomen', pattern: /\b(abdomen|stomach|belly)\b/i, left: [69, 132], right: [51, 132] },
    { label: 'Hip', pattern: /\b(hip|hips|pelvis)\b/i, left: [75, 163], right: [45, 163] },
    { label: 'Leg', pattern: /\b(leg|legs|thigh|thighs|calf|calves|shin|shins)\b/i, left: [72, 191], right: [48, 191] },
    { label: 'Knee', pattern: /\b(knee|knees)\b/i, left: [76, 211], right: [44, 211] },
    { label: 'Foot', pattern: /\b(foot|feet|ankle|ankles|toe|toes)\b/i, left: [79, 254], right: [41, 254] },
] as const;

const traumaLanguage = /\b(broken|broke|fractur(?:e|ed)|bleed(?:ing|s)?|bloody|cut|cuts|wound(?:ed)?|burn(?:ed|t|ing)?|bruis(?:e|ed)|injur(?:y|ed)|stab(?:bed)?|shot|gunshot|punctur(?:e|ed)|amputat(?:ed|ion)|severed|dislocat(?:ed|ion)|sprain(?:ed)?|hit|struck|crush(?:ed)?)\b/i;

export function externalInjuryLocation(concern: string): ExternalInjuryLocation | null {
    if (!traumaLanguage.test(concern)) return null;

    const matches = regions.filter((region) => region.pattern.test(concern));
    if (matches.length !== 1) return null;

    const region = matches[0];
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
