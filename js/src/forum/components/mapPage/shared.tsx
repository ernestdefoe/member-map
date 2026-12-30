import app from 'flarum/forum/app';
import Component from 'flarum/common/Component';
import stringToColor from 'flarum/common/utils/stringToColor';
import type { MeetupRow, Member, TripRow } from '../../api';

export const LIST_MAX = 30;
export const NEAR_MAX = 10;
export const SOURCE = 'member-map';

export type Selected =
  | { kind: 'member'; member: Member }
  | { kind: 'cluster'; members: Member[]; clusterId: number; lngLat: [number, number] }
  | { kind: 'trip'; trip: TripRow }
  | { kind: 'meetup'; meetup: MeetupRow };

export function profileUrl(slug: string): string {
  return app.route('user', { username: slug });
}

/** An avatar as DOM, text set as text. A picture that doesn't load (Gravatar may have none) becomes the initial. */
export function avatarEl(name: string, url: string | null, size = ''): HTMLElement {
  if (url) {
    const img = document.createElement('img');
    img.className = 'Avatar ' + size;
    img.src = url;
    img.alt = '';
    img.loading = 'lazy';
    img.decoding = 'async';
    img.addEventListener('error', () => img.replaceWith(initialEl(name, size)), { once: true });
    return img;
  }
  return initialEl(name, size);
}

function initialEl(name: string, size: string): HTMLElement {
  const span = document.createElement('span');
  span.className = 'Avatar ' + size;
  span.style.setProperty('--avatar-bg', '#' + stringToColor(name));
  span.textContent = (name || '?').charAt(0).toUpperCase();
  return span;
}

/** The same avatar inside Mithril views (cards, lists), drawn as DOM. */
export class Avatar extends Component<{ name: string; url: string | null; size?: string }> {
  private drawn = '';

  view() {
    return <span className="MemberMap-avatar" oncreate={(vnode: any) => this.draw(vnode.dom)} onupdate={(vnode: any) => this.draw(vnode.dom)} />;
  }

  /**
   * 🚨 Mithril keeps this element when a card or a row goes from one member to
   * another, so it has to be drawn again then. Only then: at every redraw the
   * pictures would load again and flicker.
   */
  private draw(dom: HTMLElement): void {
    const { name, url, size = '' } = this.attrs;
    const now = JSON.stringify([name, url, size]);
    if (now === this.drawn) return;
    this.drawn = now;
    dom.replaceChildren(avatarEl(name, url, size));
  }
}

export function icon(name: string): HTMLElement {
  const i = document.createElement('i');
  i.className = name;
  i.setAttribute('aria-hidden', 'true');
  return i;
}

/** "Sat, Dec 6, 7:00 PM CST": a meetup's time in its own place's zone. */
export function meetupWhen(row: MeetupRow): string {
  try {
    return new Intl.DateTimeFormat(app.translator.getLocale() || undefined, {
      weekday: 'short',
      month: 'short',
      day: 'numeric',
      hour: 'numeric',
      minute: '2-digit',
      timeZone: row[5] || undefined,
      timeZoneName: 'short',
    }).format(new Date(row[4]));
  } catch {
    // An unknown zone name in an old browser: the viewer's own time instead.
    return new Date(row[4]).toLocaleString();
  }
}
