import assert from 'node:assert/strict';
import test from 'node:test';
import { sendImageRequest } from '../../resources/js/questionnaire-image-editor.js';

const revision = 'a'.repeat(64);

class TestRequest extends EventTarget {
    static latest;
    upload = new EventTarget();
    headers = {};

    constructor() {
        super();
        TestRequest.latest = this;
    }

    open(method, url) {
        this.method = method;
        this.url = url;
    }

    setRequestHeader(name, value) {
        this.headers[name] = value;
    }

    send(body) {
        this.body = body;
    }

    respond(status, body) {
        this.status = status;
        this.responseText = JSON.stringify(body);
        this.dispatchEvent(new Event('load'));
    }
}

globalThis.XMLHttpRequest = TestRequest;

test('sends multipart with revision, CSRF and a generic filename, reports real progress', async () => {
    const progress = [];
    const upload = sendImageRequest('/imagen', 'POST', revision,
        new File(['fixture'], 'original-ficticio.png', { type: 'image/png' }),
        'csrf-fixture', value => progress.push(value));
    const request = TestRequest.latest;
    assert.equal(request.method, 'POST');
    assert.equal(request.headers['X-CSRF-TOKEN'], 'csrf-fixture');
    assert.equal(request.headers['Content-Type'], undefined);
    assert.equal(request.body.get('revision'), revision);
    assert.equal(request.body.get('image').name, 'imagen');
    const event = Object.assign(new Event('progress'), { lengthComputable: true, loaded: 25, total: 100 });
    request.upload.dispatchEvent(event);
    request.upload.dispatchEvent(new Event('load'));
    request.respond(201, { revision, question_id: 1, image_url: '/imagen' });
    assert.equal((await upload).revision, revision);
    assert.deepEqual(progress, [0.25, 1]);
});

test('sends a revision for deletion and surfaces handled HTTP errors', async () => {
    for (const status of [403, 404, 409, 413, 419, 422, 429]) {
        const removal = sendImageRequest('/imagen', 'DELETE', revision, null, 'csrf-fixture', () => {});
        const request = TestRequest.latest;
        assert.equal(request.method, 'DELETE');
        assert.deepEqual(JSON.parse(request.body), { revision });
        request.respond(status, status === 422 ? { errors: { image: ['Archivo inválido.'] } } : {});
        await assert.rejects(removal, error => error.status === status && !error.uncertain);
    }
});

test('treats a lost response or invalid acknowledgement as unconfirmed', async () => {
    const send = () => sendImageRequest('/imagen', 'DELETE', revision, null, 'csrf-fixture', () => {});
    const lost = send();
    TestRequest.latest.dispatchEvent(new Event('timeout'));
    await assert.rejects(lost, { uncertain: true });

    const malformed = send();
    TestRequest.latest.respond(200, { message: 'ok' });
    await assert.rejects(malformed, { uncertain: true });

    const internalError = send();
    TestRequest.latest.respond(500, { message: 'internal storage path' });
    await assert.rejects(internalError, error => error.uncertain && !error.message.includes('internal storage path'));
});

test('rejects a conflict with recovery guidance and sends no follow-up write', async () => {
    const upload = sendImageRequest('/imagen', 'POST', revision, new File(['fixture'], 'original.png'),
        'csrf-fixture', () => {});
    const request = TestRequest.latest;
    request.respond(409, { message: 'conflict', revision: 'b'.repeat(64) });
    await assert.rejects(upload, error =>
        error.status === 409 && error.message.includes('otra sesión') &&
        error.message.includes('Abre la versión actual'));
    assert.equal(TestRequest.latest, request);
    assert.equal(request.body.get('revision'), revision);
});
