import { bindable, customAttribute, IPlatform, resolve } from 'aurelia';
import { AbstractWebauthnAttribute, WebauthnEvent } from '@blackcube/aurelia-webauthn';
import type { IPasskeyLoginResponse } from '../interfaces';

/**
 * Signs an administrator in with a passkey: the token route sets the cookies and answers the dashboard, where the
 * page goes. When the browser cannot do WebAuthn, the block around the button goes with it (the "or" before the
 * password), marked data-passkey-login="block"; the password form stays.
 */
@customAttribute('dboard-passkey-login')
export class DboardPasskeyLoginCustomAttribute extends AbstractWebauthnAttribute {
    @bindable() public challengeUrl: string = '';
    @bindable() public tokenUrl: string = '';

    private readonly p: IPlatform = resolve(IPlatform);

    public attaching(): void {
        this.webauthnService.isAvailable()
            .then((available: boolean) => {
                if (available === false) {
                    const block = this.element.closest('[data-passkey-login="block"]');
                    if (block !== null) {
                        block.remove();
                    } else {
                        this.element.remove();
                    }
                }
            });
    }

    protected ceremony(): Promise<unknown> {
        return this.webauthnService.login(this.challengeUrl, this.tokenUrl);
    }

    protected dispatch(eventName: WebauthnEvent, detail: unknown): void {
        if (eventName === WebauthnEvent.Done) {
            const answer = detail as IPasskeyLoginResponse;
            if (answer.redirect !== undefined) {
                this.p.window.location.href = answer.redirect;
            }
        }
        super.dispatch(eventName, detail);
    }
}
