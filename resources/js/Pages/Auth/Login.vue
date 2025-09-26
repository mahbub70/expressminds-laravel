<script>
    import Template from '{Template}/Web/Pages/Auth/Login.template';
    import JetAuthenticationCard from '@/Jetstream/AuthenticationCard'
    import JetAuthenticationCardLogo from '@/Jetstream/AuthenticationCardLogo'
    import JetButton from '@/Jetstream/Button'
    import JetInput from '@/Jetstream/Input'
    import JetCheckbox from '@/Jetstream/Checkbox'
    import JetLabel from '@/Jetstream/Label'
    import JetValidationErrors from '@/Jetstream/ValidationErrors'
    import AppBasicLayout from '@/Layouts/AppBasicLayout'
    import VueRecaptcha from 'vue-recaptcha';
    import JetDialogModal from '@/Jetstream/DialogModal'
    import JetSecondaryButton from '@/Jetstream/SecondaryButton'
    import QrCode from 'vue-qrcode-component'

    export default Template({
        components: {
            AppBasicLayout,
            JetAuthenticationCard,
            JetAuthenticationCardLogo,
            JetButton,
            JetInput,
            JetCheckbox,
            JetLabel,
            JetValidationErrors,
            VueRecaptcha,
            JetDialogModal,
            JetSecondaryButton,
            QrCode
        },

        props: {
            errors: Object,
            canResetPassword: Boolean,
            status: String
        },

        data() {
            return {
                showQrCodeModal: false,
                form: this.$inertia.form({
                    email: '',
                    password: '',
                    remember: false,
                    'g-recaptcha-response': false,
                }),
                qrToken: null,
                qrKey: 0,
                qrApproved: false,
                qrCodeEnabled: false,
            }
        },
        mounted() {
            this.fetchQrCodeToken(true);

            this.fetchInterval = setInterval(() => {
                this.fetchQrCodeToken();
            }, 5000);
        },
        beforeDestroy: function(){
            clearInterval(this.fetchInterval);
        },
        methods: {
            submit() {
                this.form
                    .transform(data => ({
                        ... data,
                        remember: this.form.remember ? 'on' : ''
                    }))
                    .post(this.route('login'), {
                        onFinish: () => {
                            this.form.reset('password')
                            this.$refs.recaptcha.reset()
                        },
                    })
            },
            onVerify: function (response) {
                Object.defineProperty(this.form, 'g-recaptcha-response', {
                    value: response
                });
            },
            showReadonlyPopup() {
                this.$toast.error('New User Registration is disabled in DEMO mode, please use predefined user credentials instead.')
            },
            showQrCode() {
                this.qrCodeEnabled = true;
                this.showQrCodeModal = true;
            },
            closeQrCode() {
                this.qrCodeEnabled = false;
                this.showQrCodeModal = false;
            },
            fetchQrCodeToken(force = false) {

                if(!this.qrCodeEnabled && !force) return;

                axios.get(this.route('auth.qr-code-token'), {
                    params: {
                        prevtoken: this.qrToken
                    }
                }).then((response) => {

                    if(this.qrToken !== response.data.token) {
                        this.qrKey++;
                    }

                    this.qrToken = response.data.token;

                    if(response.data.isLogged) {
                        this.qrApproved = true;
                        window.location.reload();
                    }

                }).catch(error => {

                });
            }

        }
    });
</script>
