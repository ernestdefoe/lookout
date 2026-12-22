import Component, { type ComponentAttrs } from 'flarum/common/Component';
import type Mithril from 'mithril';
import { tileColor, type Row } from './api';

interface Attrs extends ComponentAttrs {
  monitor: Row;
  big?: boolean;
}

/**
 * The monitor's tile: the site's own icon when Lookout has one (served by Lookout, never the site),
 * else the letter tile. The icon sits on a neutral tile chosen by its tone (a dark icon on white, a
 * light one on charcoal, a full square picture edge to edge), drawn at its own size up to the tile
 * (never blown up). Same box either way, so nothing moves; a failed image falls back to the letter.
 */
export default class SiteTile extends Component<Attrs> {
  failed = false;

  view(): Mithril.Children {
    const r = this.attrs.monitor;
    const a = r.attributes;
    const size = this.attrs.big ? ' Lookout-tile--big' : '';
    if (a.iconUrl && !this.failed) {
      return (
        <span className={'Lookout-tile Lookout-tile--site Lookout-tile--' + (a.iconTone || 'dark') + size}>
          <img
            src={a.iconUrl}
            alt=""
            width={a.iconWidth || undefined}
            height={a.iconHeight || undefined}
            decoding="async"
            onerror={() => {
              this.failed = true;
              m.redraw();
            }}
          />
        </span>
      );
    }

    return (
      <span className={'Lookout-tile' + size} style={{ background: tileColor(r.id) }}>
        {String(a.name || '?')
          .charAt(0)
          .toUpperCase()}
      </span>
    );
  }
}
