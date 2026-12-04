import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import vm from 'node:vm';

function renderResult(passed, feedback) {
const config = {
  id: 7,
  csrf: 'test-csrf',
  modules: [{title: 'Test module', lessons: ['Lesson 1']}],
  contents: ['Lesson content'],
  minutes: [10],
  state: {
    completed: 1,
    passed,
    assessment: {
      score: passed ? 1 : 0,
      total: 1,
      passed,
      ...(feedback ? {feedback: [feedback]} : {})
    }
  },
  questionCount: 1,
  passRate: 80
};
const elements = new Map();
const get = selector => {
  if (!elements.has(selector)) {
    elements.set(selector, {
      textContent: selector === '#learning-config' ? JSON.stringify(config) : '',
      innerHTML: '',
      hidden: false,
      value: 0,
      disabled: false,
      controls: false,
      currentTime: 0,
      href: '',
      className: '',
      classList: {toggle() {}},
      style: {},
      listeners: {},
      attributes: {},
      setAttribute(name, value) { this.attributes[name] = value; },
      addEventListener(name, callback) { this.listeners[name] = callback; },
      load() {},
      pause() {},
      focus() {},
      scrollIntoView() {},
      replaceChildren() {}
    });
  }
  return elements.get(selector);
};
const options = ['Choice A', 'Choice B'].map(label => ({textContent: label}));
const question = {
  hidden: false,
  querySelector() { return {textContent: 'A sample question?'}; },
  querySelectorAll() { return options; }
};

vm.runInNewContext(readFileSync('assets/js/learning.js', 'utf8'), {
  document: {
    querySelector(selector) {
      return selector === '.course-lesson-view .player-grid' ? null : get(selector);
    },
    querySelectorAll(selector) {
      if (selector === '.assessment-question') return [question];
      return [];
    },
    body: {dataset: {learningView: 'player'}}
  },
  location: {search: '?id=7', hash: '#assessment-preview'},
  URLSearchParams,
  history: {replaceState() {}},
  FormData,
  window: {addEventListener() {}}
});
return get('#assessment-result').innerHTML;
}

const failedHtml = renderResult(false, {
  correct: false, answer: 1, correct_answer: 0,
  explanation: 'This must not be visible before passing.'
});
assert.match(failedHtml, /ASSESSMENT FAILED/);
assert.match(failedHtml, /0\/1 correct/);
assert.match(failedHtml, /Passing requirement: 1\/1 correct \(80%\)/);
assert.doesNotMatch(failedHtml, /Choice A|Choice B|correct_answer|explanation|This must not be visible/);

const passedHtml = renderResult(true, {
  correct: true, answer: 1, correct_answer: 0,
  explanation: 'The answer key and explanation should stay private.'
});
assert.match(passedHtml, /ASSESSMENT PASSED/);
assert.match(passedHtml, /Choice B/);
assert.match(passedHtml, /Your answer · Correct/);
assert.doesNotMatch(passedHtml, /Correct answer|answer key|assessment-result-explanation|The answer key/);

console.log('PASS: failed attempts hide question feedback; passed reviews show only the student answer and correctness.');
