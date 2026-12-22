import app from 'flarum/forum/app';
import Link from 'flarum/common/components/Link';
import type Mithril from 'mithril';

const K = {
  guestTitle: 'ernestdefoe-lookout.forum.home.guest_title',
  guestLead: 'ernestdefoe-lookout.forum.home.guest_lead',
  try: 'ernestdefoe-lookout.forum.home.try',
  how: 'ernestdefoe-lookout.forum.home.how',
  memberTitle: 'ernestdefoe-lookout.forum.home.member_title',
  memberLead: 'ernestdefoe-lookout.forum.home.member_lead',
  open: 'ernestdefoe-lookout.forum.home.open',
  add: 'ernestdefoe-lookout.forum.home.add',
  f1t: 'ernestdefoe-lookout.forum.home.f1_title',
  f1d: 'ernestdefoe-lookout.forum.home.f1_text',
  f2t: 'ernestdefoe-lookout.forum.home.f2_title',
  f2d: 'ernestdefoe-lookout.forum.home.f2_text',
  f3t: 'ernestdefoe-lookout.forum.home.f3_title',
  f3d: 'ernestdefoe-lookout.forum.home.f3_text',
};
const t = (k: string) => app.translator.trans(k);

/**
 * The "Lookout" Page Builder block (homepage): what Lookout is and a way in for guests, straight to the
 * dashboard for members who use it. It reads only what every page already has (the session and
 * Lookout's forum attributes): no request, no query. Page Builder's own section classes (PBsec-*)
 * give it the page's look, light and dark, in every theme. Nothing before Lookout is open.
 */
const LookoutHomeBlock: Mithril.Component = {
  view() {
    const open = app.forum.attribute<boolean>('lookoutOpen');
    const canUse = app.forum.attribute<boolean>('lookoutCanUse');
    if (!open && !canUse) return null; // the section collapses (Page Builder watches empty blocks)
    const dash = app.route('ernestdefoe-lookout.dashboard');
    // in-app pages through Link (routed in the app; new tab and modifier clicks work as usual)
    const link = (cls: string, href: string, label: Mithril.Children) => (
      <Link className={'PBsec-btn ' + cls} href={href}>
        {label}
      </Link>
    );

    if (app.session.user && canUse) {
      return (
        <div className="LookoutHome LookoutHome--member">
          <h2 className="PBsec-h2">
            <i className="fas fa-binoculars" aria-hidden="true" /> {t(K.memberTitle)}
          </h2>
          <p className="PBsec-lead">{t(K.memberLead)}</p>
          <div className="PBsec-btns">
            {link('PBsec-btn--pri', dash, t(K.open))}
            {link('PBsec-btn--sec', app.route('ernestdefoe-lookout.add'), t(K.add))}
          </div>
        </div>
      );
    }

    return (
      <div className="LookoutHome LookoutHome--guest">
        <h2 className="PBsec-h2">
          <i className="fas fa-binoculars" aria-hidden="true" /> {t(K.guestTitle)}
        </h2>
        <p className="PBsec-lead">{t(K.guestLead)}</p>
        <div className="PBsec-grid3">
          {[
            ['fas fa-heart-pulse', K.f1t, K.f1d],
            ['fas fa-shield-halved', K.f2t, K.f2d],
            ['fas fa-signal', K.f3t, K.f3d],
          ].map(([icon, title, text]) => (
            <div className="PBsec-card">
              <div className="PBsec-cico">
                <i className={icon} aria-hidden="true" />
              </div>
              <div className="PBsec-cardHead">
                <h3>{t(title)}</h3>
              </div>
              <p>{t(text)}</p>
            </div>
          ))}
        </div>
        <div className="PBsec-btns">
          {link('PBsec-btn--pri', dash, t(K.try))}
          <a className="PBsec-btn PBsec-btn--sec" href={app.forum.attribute<string>('baseUrl') + '/kb/ext-lookout'}>
            {t(K.how)}
          </a>
        </div>
      </div>
    );
  },
};

/** Registers the block with Page Builder, only where Page Builder is enabled (as extend.php does). */
export default function registerHomeBlock(): void {
  const flarum = (globalThis as any).flarum;
  if (!flarum?.extensions || !('ernestdefoe-page-builder' in flarum.extensions)) return;
  const block = { type: 'lookout', component: LookoutHomeBlock };
  // Page Builder drains this queue on every lookup, so initializer order doesn't matter.
  const queue = ((globalThis as any).PageBuilderBlockQueue = (globalThis as any).PageBuilderBlockQueue || []);
  queue.push(block);
  const pb = (app as any).pageBuilder;
  if (pb?.registerBlock) pb.registerBlock(block.type, block.component);
}
