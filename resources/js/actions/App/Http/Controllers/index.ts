import SitemapController from './SitemapController'
import RobotsController from './RobotsController'
import DashboardController from './DashboardController'
import PendingInvitationAcceptanceController from './PendingInvitationAcceptanceController'
import Auth from './Auth'
import CategoryController from './CategoryController'
import ProductController from './ProductController'
import ProductStockController from './ProductStockController'
import InventoryTransactionController from './InventoryTransactionController'
import CustomerController from './CustomerController'
import BroadcastEstimateController from './BroadcastEstimateController'
import BroadcastController from './BroadcastController'
import BroadcastCancellationController from './BroadcastCancellationController'
import OrderController from './OrderController'
import OrderItemController from './OrderItemController'
import CheckOrderCouponController from './CheckOrderCouponController'
import OrderCouponController from './OrderCouponController'
import OrderPaymentController from './OrderPaymentController'
import OrderPaymentRequestController from './OrderPaymentRequestController'
import OrderFulfillmentController from './OrderFulfillmentController'
import OrderCancellationController from './OrderCancellationController'
import OrderConfirmationController from './OrderConfirmationController'
import CouponController from './CouponController'
import PaymentController from './PaymentController'
import BusinessUserController from './BusinessUserController'
import TeamInvitationController from './TeamInvitationController'
import ResendTeamInvitationController from './ResendTeamInvitationController'
import RoleController from './RoleController'
import UserController from './UserController'
import UserImpersonationController from './UserImpersonationController'
import Users from './Users'
import Admin from './Admin'
import Onboarding from './Onboarding'
import Storefront from './Storefront'
import Webhooks from './Webhooks'
import BusinessInvitationController from './BusinessInvitationController'
import InvitationAcceptanceController from './InvitationAcceptanceController'
import InvitationRegistrationController from './InvitationRegistrationController'
import Settings from './Settings'

const Controllers = {
    SitemapController: Object.assign(SitemapController, SitemapController),
    RobotsController: Object.assign(RobotsController, RobotsController),
    DashboardController: Object.assign(DashboardController, DashboardController),
    PendingInvitationAcceptanceController: Object.assign(PendingInvitationAcceptanceController, PendingInvitationAcceptanceController),
    Auth: Object.assign(Auth, Auth),
    CategoryController: Object.assign(CategoryController, CategoryController),
    ProductController: Object.assign(ProductController, ProductController),
    ProductStockController: Object.assign(ProductStockController, ProductStockController),
    InventoryTransactionController: Object.assign(InventoryTransactionController, InventoryTransactionController),
    CustomerController: Object.assign(CustomerController, CustomerController),
    BroadcastEstimateController: Object.assign(BroadcastEstimateController, BroadcastEstimateController),
    BroadcastController: Object.assign(BroadcastController, BroadcastController),
    BroadcastCancellationController: Object.assign(BroadcastCancellationController, BroadcastCancellationController),
    OrderController: Object.assign(OrderController, OrderController),
    OrderItemController: Object.assign(OrderItemController, OrderItemController),
    CheckOrderCouponController: Object.assign(CheckOrderCouponController, CheckOrderCouponController),
    OrderCouponController: Object.assign(OrderCouponController, OrderCouponController),
    OrderPaymentController: Object.assign(OrderPaymentController, OrderPaymentController),
    OrderPaymentRequestController: Object.assign(OrderPaymentRequestController, OrderPaymentRequestController),
    OrderFulfillmentController: Object.assign(OrderFulfillmentController, OrderFulfillmentController),
    OrderCancellationController: Object.assign(OrderCancellationController, OrderCancellationController),
    OrderConfirmationController: Object.assign(OrderConfirmationController, OrderConfirmationController),
    CouponController: Object.assign(CouponController, CouponController),
    PaymentController: Object.assign(PaymentController, PaymentController),
    BusinessUserController: Object.assign(BusinessUserController, BusinessUserController),
    TeamInvitationController: Object.assign(TeamInvitationController, TeamInvitationController),
    ResendTeamInvitationController: Object.assign(ResendTeamInvitationController, ResendTeamInvitationController),
    RoleController: Object.assign(RoleController, RoleController),
    UserController: Object.assign(UserController, UserController),
    UserImpersonationController: Object.assign(UserImpersonationController, UserImpersonationController),
    Users: Object.assign(Users, Users),
    Admin: Object.assign(Admin, Admin),
    Onboarding: Object.assign(Onboarding, Onboarding),
    Storefront: Object.assign(Storefront, Storefront),
    Webhooks: Object.assign(Webhooks, Webhooks),
    BusinessInvitationController: Object.assign(BusinessInvitationController, BusinessInvitationController),
    InvitationAcceptanceController: Object.assign(InvitationAcceptanceController, InvitationAcceptanceController),
    InvitationRegistrationController: Object.assign(InvitationRegistrationController, InvitationRegistrationController),
    Settings: Object.assign(Settings, Settings),
}

export default Controllers