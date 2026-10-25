const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const sandbox = {window: {}, document: {addEventListener(){}}};
vm.runInNewContext(fs.readFileSync('assets/js/currency-formatter.js','utf8'), sandbox);
const format = sandbox.window.formatCurrency;
for (const [input, expected] of [['1234.56','1,234.56'],['1,234.56','1,234.56'],['0.05','0.05'],['000123.40','123.40'],['1234.','1,234.'],['',''],['123456789.99','123,456,789.99']]) {
    assert.equal(format(input), expected, input);
}
console.log('7 currency formatter checks passed.');