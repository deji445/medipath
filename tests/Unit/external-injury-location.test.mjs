import assert from 'node:assert/strict';
import test from 'node:test';
import { externalInjuryLocation } from '../../resources/js/lib/external-injury-location.ts';

test('marks a clearly reported limb injury without inventing a side', () => {
    const result = externalInjuryLocation('my leg is broken');
    assert.equal(result?.label, 'Leg');
    assert.equal(result?.side, 'unspecified');
    assert.equal(result?.points.length, 2);
});

test('shows a reported limb or eye area for localized pain without implying trauma', () => {
    assert.equal(externalInjuryLocation('my leg hurts')?.label, 'Leg');
    assert.equal(externalInjuryLocation('my eyes have been hurting for 3 weeks')?.label, 'Eye');
    assert.equal(externalInjuryLocation('my left ankle is sore')?.label, 'Left Foot');
});

test('uses patient left and right rather than viewer left and right', () => {
    const left = externalInjuryLocation('cut on my left arm');
    const right = externalInjuryLocation('cut on my right arm');
    assert.equal(left?.label, 'Left Arm');
    assert.equal(right?.label, 'Right Arm');
    assert.ok(left.points[0].x > right.points[0].x);
});

test('does not present an injury marker for internal pain or multiple uncertain sites', () => {
    assert.equal(externalInjuryLocation('my stomach hurts'), null);
    assert.equal(externalInjuryLocation('chest pain'), null);
    assert.equal(externalInjuryLocation('my arm and leg were cut'), null);
});
