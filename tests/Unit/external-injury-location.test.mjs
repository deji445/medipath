import assert from 'node:assert/strict';
import test from 'node:test';
import { externalInjuryDetail, externalInjuryLocation } from '../../resources/js/lib/external-injury-location.ts';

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
    assert.deepEqual(externalInjuryLocation('my chest hurts')?.points, [{ x: 60, y: 130 }]);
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
    assert.equal(externalInjuryLocation('my arm and leg were cut'), null);
});

test('uses close-up references only for a single reported external area', () => {
    assert.equal(externalInjuryDetail('my leg hurts')?.area, 'Leg');
    assert.equal(externalInjuryDetail('my leg hurts')?.points.length, 0);
    assert.equal(externalInjuryDetail('my calf hurts')?.part, 'Calf');
    assert.equal(externalInjuryDetail('my calf hurts')?.points.length, 1);
    assert.equal(externalInjuryDetail('my left elbow is cut')?.part, 'Elbow');
    assert.equal(externalInjuryDetail('my stomach hurts'), null);
    assert.equal(externalInjuryDetail('my arm and leg were cut'), null);
});

test('face close-up respects the patient-reported side', () => {
    const left = externalInjuryDetail('my left eye is bleeding');
    const right = externalInjuryDetail('my right eye is bleeding');
    const both = externalInjuryDetail('my eyes are bleeding');
    assert.equal(left?.area, 'Face');
    assert.equal(left?.points.length, 1);
    assert.ok(left.points[0].x > right.points[0].x);
    assert.equal(both?.points.length, 2);
    assert.deepEqual(both?.points.map((point) => point.y), [74, 74]);
});

test('head detail marks the selected front, back, or side without showing the full body first', () => {
    const front = externalInjuryDetail('pain at the front of my head');
    const back = externalInjuryDetail('pain at the back of my head');
    const left = externalInjuryDetail('pain on the left side of my head');
    assert.equal(front?.part, 'Front of head');
    assert.equal(back?.part, 'Back of head');
    assert.equal(front?.points.length, 1);
    assert.equal(back?.points.length, 1);
    assert.equal(left?.area, 'Face');
    assert.equal(left?.points.length, 1);
});
