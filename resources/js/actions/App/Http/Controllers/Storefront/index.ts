import ShopDirectoryController from './ShopDirectoryController'
import StorefrontController from './StorefrontController'
import StorefrontOrderController from './StorefrontOrderController'
import PublicOrderController from './PublicOrderController'
import PublicOrderDeliveryController from './PublicOrderDeliveryController'
import PublicOrderCouponController from './PublicOrderCouponController'
import PublicOrderPaymentController from './PublicOrderPaymentController'
import PaystackCallbackController from './PaystackCallbackController'

const Storefront = {
    ShopDirectoryController: Object.assign(ShopDirectoryController, ShopDirectoryController),
    StorefrontController: Object.assign(StorefrontController, StorefrontController),
    StorefrontOrderController: Object.assign(StorefrontOrderController, StorefrontOrderController),
    PublicOrderController: Object.assign(PublicOrderController, PublicOrderController),
    PublicOrderDeliveryController: Object.assign(PublicOrderDeliveryController, PublicOrderDeliveryController),
    PublicOrderCouponController: Object.assign(PublicOrderCouponController, PublicOrderCouponController),
    PublicOrderPaymentController: Object.assign(PublicOrderPaymentController, PublicOrderPaymentController),
    PaystackCallbackController: Object.assign(PaystackCallbackController, PaystackCallbackController),
}

export default Storefront