import { test } from 'node:test';
import assert from 'node:assert/strict';
import { checkValue, counterText, draftFields, normaliseUrl, phoneDigits, summaryHeading } from '../../resources/js/application-form.js';

test('bare domains get https and handles stay as typed', () => {
    assert.equal(normaliseUrl(' www.example.be '), 'https://www.example.be');
    assert.equal(normaliseUrl('instagram.com/sam'), 'https://instagram.com/sam');
    assert.equal(normaliseUrl('http://example.be'), 'http://example.be');
    assert.equal(normaliseUrl('@sam'), '@sam');
    assert.equal(normaliseUrl('javascript:alert(1)'), 'javascript:alert(1)');
    assert.equal(normaliseUrl('   '), '');
});

test('required answers return the server-rendered message', () => {
    assert.equal(checkValue('  ', { required: true }, { required: 'Tell us your name.' }), 'Tell us your name.');
    assert.equal(checkValue('', { required: false }), '');
    assert.equal(checkValue('Sam', { required: true }, { required: 'x' }), '');
});

test('email, url and phone kinds use the type message', () => {
    const messages = { type: 'Check this.' };
    assert.equal(checkValue('sam@', { kind: 'email' }, messages), 'Check this.');
    assert.equal(checkValue('sam@example.com', { kind: 'email' }, messages), '');
    assert.equal(checkValue('@sam', { kind: 'url' }, messages), 'Check this.');
    assert.equal(checkValue('www.example.be', { kind: 'url' }, messages), '');
    assert.equal(checkValue('0470', { kind: 'phone' }, messages), 'Check this.');
    assert.equal(checkValue('+32 470 12 34 56', { kind: 'phone' }, messages), '');
    assert.equal(phoneDigits('(02) 123.45.67'), 9);
});

test('summary heading counts answers', () => {
    assert.equal(summaryHeading(1), 'One answer needs a look before you send.');
    assert.equal(summaryHeading(3), '3 answers need a look before you send.');
    assert.equal(summaryHeading(0), 'Some details need your attention.');
});

test('counter shows after 80 percent of a long limit only', () => {
    assert.equal(counterText(3999, 5000), '');
    assert.equal(counterText(4812, 5000), '4,812 of 5,000 characters');
    assert.equal(counterText(1900, 2000), '1,900 of 2,000 characters');
    assert.equal(counterText(250, 255), '');
});

test('drafts never keep hidden, token or spam fields', () => {
    const kept = draftFields([{ name: 'name' }, { name: '_token' }, { name: '_submission_token' }, { name: 'cf-turnstile-response' }, { name: 'website_confirmation' }, { name: '' }]);
    assert.deepEqual(kept.map(entry => entry.name), ['name']);
});
