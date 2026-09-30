import RoleController from './RoleController'
import UserController from './UserController'
import CategoryController from './CategoryController'
import ProductController from './ProductController'
import ProductStockController from './ProductStockController'
import InventoryTransactionController from './InventoryTransactionController'
import CustomerController from './CustomerController'
import OrderController from './OrderController'
import OrderPaymentController from './OrderPaymentController'
import OrderFulfillmentController from './OrderFulfillmentController'
import OrderCancellationController from './OrderCancellationController'
import BusinessUserController from './BusinessUserController'
import TeamInvitationController from './TeamInvitationController'
import ResendTeamInvitationController from './ResendTeamInvitationController'
import PendingInvitationAcceptanceController from './PendingInvitationAcceptanceController'
import Admin from './Admin'
import Storefront from './Storefront'
import BusinessInvitationController from './BusinessInvitationController'
import InvitationAcceptanceController from './InvitationAcceptanceController'
import InvitationRegistrationController from './InvitationRegistrationController'
import Settings from './Settings'

const Controllers = {
    RoleController: Object.assign(RoleController, RoleController),
    UserController: Object.assign(UserController, UserController),
    CategoryController: Object.assign(CategoryController, CategoryController),
    ProductController: Object.assign(ProductController, ProductController),
    ProductStockController: Object.assign(ProductStockController, ProductStockController),
    InventoryTransactionController: Object.assign(InventoryTransactionController, InventoryTransactionController),
    CustomerController: Object.assign(CustomerController, CustomerController),
    OrderController: Object.assign(OrderController, OrderController),
    OrderPaymentController: Object.assign(OrderPaymentController, OrderPaymentController),
    OrderFulfillmentController: Object.assign(OrderFulfillmentController, OrderFulfillmentController),
    OrderCancellationController: Object.assign(OrderCancellationController, OrderCancellationController),
    BusinessUserController: Object.assign(BusinessUserController, BusinessUserController),
    TeamInvitationController: Object.assign(TeamInvitationController, TeamInvitationController),
    ResendTeamInvitationController: Object.assign(ResendTeamInvitationController, ResendTeamInvitationController),
    PendingInvitationAcceptanceController: Object.assign(PendingInvitationAcceptanceController, PendingInvitationAcceptanceController),
    Admin: Object.assign(Admin, Admin),
    Storefront: Object.assign(Storefront, Storefront),
    BusinessInvitationController: Object.assign(BusinessInvitationController, BusinessInvitationController),
    InvitationAcceptanceController: Object.assign(InvitationAcceptanceController, InvitationAcceptanceController),
    InvitationRegistrationController: Object.assign(InvitationRegistrationController, InvitationRegistrationController),
    Settings: Object.assign(Settings, Settings),
}

export default Controllers