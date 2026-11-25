import BusinessOnboardingController from './BusinessOnboardingController'
import OrderController from './OrderController'
import PaymentController from './PaymentController'
import SubscriptionPaymentIndexController from './SubscriptionPaymentIndexController'
import PaymentRefundController from './PaymentRefundController'
import PaymentEventController from './PaymentEventController'
import PayoutRequestController from './PayoutRequestController'
import ResendBusinessInvitationController from './ResendBusinessInvitationController'
import BusinessInvitationController from './BusinessInvitationController'
import BusinessOwnerController from './BusinessOwnerController'
import BusinessApprovalController from './BusinessApprovalController'
import BusinessChangeRequestController from './BusinessChangeRequestController'
import BusinessRejectionController from './BusinessRejectionController'
import SubscriptionPaymentController from './SubscriptionPaymentController'

const Admin = {
    BusinessOnboardingController: Object.assign(BusinessOnboardingController, BusinessOnboardingController),
    OrderController: Object.assign(OrderController, OrderController),
    PaymentController: Object.assign(PaymentController, PaymentController),
    SubscriptionPaymentIndexController: Object.assign(SubscriptionPaymentIndexController, SubscriptionPaymentIndexController),
    PaymentRefundController: Object.assign(PaymentRefundController, PaymentRefundController),
    PaymentEventController: Object.assign(PaymentEventController, PaymentEventController),
    PayoutRequestController: Object.assign(PayoutRequestController, PayoutRequestController),
    ResendBusinessInvitationController: Object.assign(ResendBusinessInvitationController, ResendBusinessInvitationController),
    BusinessInvitationController: Object.assign(BusinessInvitationController, BusinessInvitationController),
    BusinessOwnerController: Object.assign(BusinessOwnerController, BusinessOwnerController),
    BusinessApprovalController: Object.assign(BusinessApprovalController, BusinessApprovalController),
    BusinessChangeRequestController: Object.assign(BusinessChangeRequestController, BusinessChangeRequestController),
    BusinessRejectionController: Object.assign(BusinessRejectionController, BusinessRejectionController),
    SubscriptionPaymentController: Object.assign(SubscriptionPaymentController, SubscriptionPaymentController),
}

export default Admin