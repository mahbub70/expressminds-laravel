<script>
    import Template from '{Template}/Web/Pages/AutomaticKyc/Index.template';
    import AppBasicLayout from '@/Layouts/AppBasicLayout';

    export default Template({
        components: {
            AppBasicLayout,
        },

        props: {
            isVerified: Boolean, // comes from controller
            plan: String,
            kycStringStatus: String,
            rejectReason: String,
        },

        data() {
            return {
                form: this.$inertia.form()
            }
        },

        methods: {
            submit() {
                // change route name to your actual kyc submission route
                this.form.post(this.route('automatic.user.kyc.redirect', this.plan))
            },
        },
    });
</script>
