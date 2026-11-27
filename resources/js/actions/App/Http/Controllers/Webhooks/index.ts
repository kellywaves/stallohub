import MoolreWebhookController from './MoolreWebhookController'
import PaystackWebhookController from './PaystackWebhookController'

const Webhooks = {
    MoolreWebhookController: Object.assign(MoolreWebhookController, MoolreWebhookController),
    PaystackWebhookController: Object.assign(PaystackWebhookController, PaystackWebhookController),
}

export default Webhooks