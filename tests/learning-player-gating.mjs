import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import vm from 'node:vm';

const config = {
  id: 7,
  csrf: 'test-csrf',
  modules: [{title: 'Test module', lessons: ['Lesson 1', 'Lesson 2', 'Lesson 3']}],
  contents: ['Lesson one content', 'Lesson two content', 'Lesson three content'],
  minutes: [10, 12, 15],
  state: {completed: 0, passed: false, assessment: null},
  questionCount: 0,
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
      controls: true,
      currentTime: 0,
      duration: 0,
      href: '',
      className: '',
      style: {},
      classList: {toggle() {}},
      listeners: {},
      attributes: {},
      setAttribute(name, value) { this.attributes[name] = value; },
      addEventListener(name, callback) { this.listeners[name] = callback; },
      load() {},
      pause() { this.pauseCount = (this.pauseCount || 0) + 1; },
      focus() {},
      scrollIntoView() {},
      replaceChildren() {}
    });
  }
  return elements.get(selector);
};
const selectors = ['#player-modules', '#lesson-video', '#learning-notice'];
let savedState = null;

vm.runInNewContext(readFileSync('assets/js/learning.js', 'utf8'), {
  document: {
    querySelector(selector) {
      if (selector === '.course-lesson-view .player-grid') return {querySelector() { return null; }};
      return get(selector);
    },
    querySelectorAll(selector) {
      if (selector === '.learning-progress') return [get(selector)];
      if (selector === '#assessment-form input') return [];
      return [];
    },
    body: {dataset: {learningView: 'player'}}
  },
  location: {search: '?id=7', hash: ''},
  URLSearchParams,
  history: {replaceState() {}},
  FormData,
  fetch: async () => ({
    ok: true,
    async json() {
      savedState = {completed: 1, passed: false, assessment: null};
      return savedState;
    }
  }),
  requestAnimationFrame(callback) { callback(); },
  setTimeout() { return 0; },
  clearTimeout() {},
  window: {addEventListener() {}}
});

const playerModules = get(selectors[0]);
const video = get(selectors[1]);
const lessonButtons = playerModules.innerHTML.match(/<button type="button" data-lesson="[^"]+"[^>]*>/g);
assert.equal(lessonButtons.length, 3);
assert.ok(!lessonButtons[0].includes(' disabled'));
assert.ok(lessonButtons.slice(1).every(button => button.includes(' disabled')));
assert.match(lessonButtons[1], /locked until the previous lesson is completed/i);

playerModules.listeners.click({
  target: {closest: () => ({disabled: false, dataset: {lesson: '1'}})}
});
assert.equal(video.controls, true, 'Native video controls should remain enabled on every lesson.');
video.listeners.play({currentTarget: video});
assert.ok(video.pauseCount > 0, 'Playback attempts on a locked video should be paused.');
assert.match(get('#learning-notice').textContent, /complete the previous lesson/i);

playerModules.listeners.click({
  target: {closest: () => ({disabled: false, dataset: {lesson: '0'}})}
});
video.duration = 100;
video.currentTime = 100;
video.listeners.ended({currentTarget: video});
await new Promise(resolve => setTimeout(resolve, 0));
assert.equal(savedState.completed, 1);
assert.equal(video.controls, true, 'Lesson completion must not change native controls.');

playerModules.listeners.click({
  target: {closest: () => ({disabled: false, dataset: {lesson: '1'}})}
});
assert.equal(video.controls, true, 'Native controls remain available after the next lesson unlocks.');
const unlockedButtons = playerModules.innerHTML.match(/<button type="button" data-lesson="[^"]+"[^>]*>/g);
assert.ok(!unlockedButtons[1].includes(' disabled'), 'The next lesson should unlock after completion.');

console.log('PASS: native controls remain enabled, locked lesson playback is blocked, completion saves, and the next lesson unlocks.');
