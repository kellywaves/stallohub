import ShopDirectoryController from './ShopDirectoryController'
import OrderTrackingController from './OrderTrackingController'
import StorefrontController from './StorefrontController'
import StorefrontOrderController from './StorefrontOrderController'
import StorefrontCouponCheckController from './StorefrontCouponCheckController'
import PublicOrderController from './PublicOrderController'
import PublicOrderDeliveryController from './PublicOrderDeliveryController'
import OrderReceiptController from './OrderReceiptController'
import OrderReceiptProblemController from './OrderReceiptProblemController'
import PublicOrderCouponController from './PublicOrderCouponController'
import PublicOrderPaymentController from './PublicOrderPaymentController'
import OnlinePaymentReturnController from './OnlinePaymentReturnController'

const Storefront = {
    ShopDirectoryController: Object.assign(ShopDirectoryController, ShopDirectoryController),
    OrderTrackingController: Object.assign(OrderTrackingController, OrderTrackingController),
    StorefrontController: Object.assign(StorefrontController, StorefrontController),
    StorefrontOrderController: Object.assign(StorefrontOrderController, StorefrontOrderController),
    StorefrontCouponCheckController: Object.assign(StorefrontCouponCheckController, StorefrontCouponCheckController),
    PublicOrderController: Object.assign(PublicOrderController, PublicOrderController),
    PublicOrderDeliveryController: Object.assign(PublicOrderDeliveryController, PublicOrderDeliveryController),
    OrderReceiptController: Object.assign(OrderReceiptController, OrderReceiptController),
    OrderReceiptProblemController: Object.assign(OrderReceiptProblemController, OrderReceiptProblemController),
    PublicOrderCouponController: Object.assign(PublicOrderCouponController, PublicOrderCouponController),
    PublicOrderPaymentController: Object.assign(PublicOrderPaymentController, PublicOrderPaymentController),
    OnlinePaymentReturnController: Object.assign(OnlinePaymentReturnController, OnlinePaymentReturnController),
}

export default Storefront