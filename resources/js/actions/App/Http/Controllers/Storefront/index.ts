import PublicOrderController from './PublicOrderController'
import PublicOrderDeliveryController from './PublicOrderDeliveryController'

const Storefront = {
    PublicOrderController: Object.assign(PublicOrderController, PublicOrderController),
    PublicOrderDeliveryController: Object.assign(PublicOrderDeliveryController, PublicOrderDeliveryController),
}

export default Storefront