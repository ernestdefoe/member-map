import { beforeEach, test } from 'node:test';
import assert from 'node:assert/strict';
import { Avatar } from '../src/forum/components/mapPage/shared';

type Who = { name: string; url: string | null; size?: string };
const ANA: Who = { name: 'Ana', url: 'https://forum.test/ana.png', size: 'Avatar--size48' };
const BEN: Who = { name: 'Ben', url: 'https://forum.test/ben.png', size: 'Avatar--size48' };
const CAT: Who = { name: 'Cat', url: null, size: 'Avatar--size48' };

let root: HTMLElement;
/** The card stays open; only the member in it changes, as on the map. */
const show = (who: Who) => m.render(root, <div className="MemberMapCard">{m(Avatar, who)}</div>);
const picture = () => root.querySelector('.MemberMap-avatar')!.children;
const seen = () => {
  assert.equal(picture().length, 1);
  const el = picture()[0] as HTMLImageElement;
  return el.tagName === 'IMG' ? el.src : el.textContent;
};

beforeEach(() => {
  root = document.createElement('div');
});

test('an open card shows the picture of the member it now names', () => {
  const shown = [ANA, BEN, CAT, ANA].map((who) => (show(who), seen()));
  assert.deepEqual(shown, [ANA.url, BEN.url, 'C', ANA.url]);
});

test('two members without a picture each have their own initial', () => {
  show(CAT);
  show({ ...CAT, name: 'Dan' });
  assert.equal(seen(), 'D');
});

test('a redraw keeps the picture: nothing loads again', () => {
  show(ANA);
  const before = picture()[0];
  show({ ...ANA });
  show({ ...ANA });
  assert.equal(picture()[0], before);
});

test("a picture that doesn't load becomes the initial, for the second member too", () => {
  show(ANA);
  const first = picture()[0];
  show(BEN);
  first.dispatchEvent(new window.Event('error'));
  assert.equal(seen(), BEN.url, "the first member's failure leaves the second alone");

  picture()[0].dispatchEvent(new window.Event('error'));
  assert.equal(seen(), 'B');
  show({ ...BEN });
  assert.equal(seen(), 'B', 'and is not tried again at every redraw');

  show(ANA);
  assert.equal(seen(), ANA.url);
});
