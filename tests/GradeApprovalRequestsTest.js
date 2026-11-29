const fs = require('fs');
const vm = require('vm');
const assert = require('assert/strict');
const path = require('path');
let checks = 0;
const payloads = [];
for (const [file, fn, next] of [
    ['admin_grade.php', 'approve_period_grade', 'approve_subject'],
    ['for_verification.php', 'approve_grade', 'approve_subject']
]) {
    const source = fs.readFileSync(path.join(__dirname, '../admin/grade', file), 'utf8');
    const start = source.indexOf('\tfunction ' + fn + '(');
    const end = source.indexOf('\tfunction ' + next + '(', start);
    assert(start >= 0 && end > start); checks++;
    const script = source.slice(start, end);
    for (const period of ['prelim', 'midterm', 'final']) {
        let request, reloads = 0, errors = [], ended = 0;
        const $ = () => ({ prop() { return this; } });
        $.ajax = options => { request = options; };
        const context = vm.createContext({ $, _base_url_: '/rmis/', console,
            start_loader() {}, end_loader() { ended++; },
            alert_toast(message) { errors.push(message); },
            location: { reload() { reloads++; } }
        });
        vm.runInContext(script, context);
        context[fn](9001, period);
        assert.equal(request.url, '/rmis/classes/Master.php?f=approve_grade'); checks++;
        assert.equal(request.method, 'POST'); checks++;
        assert.deepEqual(JSON.parse(JSON.stringify(request.data)), { id: 9001, period }); checks++;
        assert.equal(request.dataType, 'json'); checks++;
        request.success({ status: 'success' });
        assert.equal(reloads, 1); checks++;
        request.success({ status: 'failed', msg: 'This period has not been submitted.' });
        assert.equal(errors[0], 'This period has not been submitted.'); checks++;
        assert.equal(ended, 1); checks++;
        assert.equal(reloads, 1); checks++;
        payloads.push({ source: file, ...JSON.parse(JSON.stringify(request.data)) });
    }
}
fs.writeFileSync(path.join(__dirname, '../tmp/grade-approval-request-payloads.json'), JSON.stringify(payloads));
console.log(`PASS ${checks} actual Grades View / For Verification JavaScript request checks`);
