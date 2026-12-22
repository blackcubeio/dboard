import { bindable, customAttribute, IEventAggregator, resolve } from 'aurelia';
import { AbstractWebauthnAttribute, WebauthnEvent } from '@blackcube/aurelia-webauthn';
import { Channels, ToasterAction, UiLevel, UiToastIcon, publishToastAndAjaxify } from '@blackcube/aurelia-kit';
import type { IToast, IToastAjaxify, IToaster } from '@blackcube/aurelia-kit';

/**
 * Enrols a passkey for the signed-in administrator. The answer of the account route carries the toast and the reload
 * of the list, published as the other dboard actions do; a ceremony that fails (refused by the authenticator,
 * cancelled, unreachable server) shows the error toast of the view.
 */
@customAttribute('dboard-passkey-enrol')
export class DboardPasskeyEnrolCustomAttribute extends AbstractWebauthnAttribute {
    @bindable() public challengeUrl: string = '';
    @bindable() public enrolUrl: string = '';
    @bindable() public errorTitle: string = 'Error';
    @bindable() public errorContent: string = 'Failed to add passkey.';

    private readonly ea: IEventAggregator = resolve(IEventAggregator);

    protected ceremony(): Promise<unknown> {
        return this.webauthnService.enrol('', this.challengeUrl, this.enrolUrl);
    }

    protected dispatch(eventName: WebauthnEvent, detail: unknown): void {
        if (eventName === WebauthnEvent.Done) {
            publishToastAndAjaxify(this.ea, detail as IToastAjaxify);
        } else {
            this.ea.publish(Channels.Toaster, <IToaster>{
                action: ToasterAction.Add,
                toast: <IToast>{
                    level: UiLevel.Danger,
                    icon: UiToastIcon.Danger,
                    title: this.errorTitle,
                    content: this.errorContent,
                    duration: 5000,
                },
            });
        }
        super.dispatch(eventName, detail);
    }
}
