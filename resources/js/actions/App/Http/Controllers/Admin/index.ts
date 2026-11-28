import BusinessOnboardingController from './BusinessOnboardingController'
import OrderController from './OrderController'
import PaymentController from './PaymentController'
import SubscriptionPaymentIndexController from './SubscriptionPaymentIndexController'
import SenderIdApplicationController from './SenderIdApplicationController'
import BroadcastController from './BroadcastController'
import BroadcastCancellationController from './BroadcastCancellationController'
import PaymentRefundController from './PaymentRefundController'
import PaymentEventController from './PaymentEventController'
import PayoutRequestController from './PayoutRequestController'
import OrderPayoutController from './OrderPayoutController'
import OrderPayoutReleaseController from './OrderPayoutReleaseController'
import OrderPayoutRefundController from './OrderPayoutRefundController'
import OrderPayoutManualPaymentController from './OrderPayoutManualPaymentController'
import OrderPayoutCheckController from './OrderPayoutCheckController'
import OrderPayoutFailureController from './OrderPayoutFailureController'
import OrderPayoutRefundOutcomeController from './OrderPayoutRefundOutcomeController'
import ResendBusinessInvitationController from './ResendBusinessInvitationController'
import BusinessInvitationController from './BusinessInvitationController'
import BusinessOwnerController from './BusinessOwnerController'
import BusinessApprovalController from './BusinessApprovalController'
import BusinessChangeRequestController from './BusinessChangeRequestController'
import BusinessRejectionController from './BusinessRejectionController'
import SubscriptionPaymentController from './SubscriptionPaymentController'
import SmsCreditTopUpController from './SmsCreditTopUpController'

const Admin = {
    BusinessOnboardingController: Object.assign(BusinessOnboardingController, BusinessOnboardingController),
    OrderController: Object.assign(OrderController, OrderController),
    PaymentController: Object.assign(PaymentController, PaymentController),
    SubscriptionPaymentIndexController: Object.assign(SubscriptionPaymentIndexController, SubscriptionPaymentIndexController),
    SenderIdApplicationController: Object.assign(SenderIdApplicationController, SenderIdApplicationController),
    BroadcastController: Object.assign(BroadcastController, BroadcastController),
    BroadcastCancellationController: Object.assign(BroadcastCancellationController, BroadcastCancellationController),
    PaymentRefundController: Object.assign(PaymentRefundController, PaymentRefundController),
    PaymentEventController: Object.assign(PaymentEventController, PaymentEventController),
    PayoutRequestController: Object.assign(PayoutRequestController, PayoutRequestController),
    OrderPayoutController: Object.assign(OrderPayoutController, OrderPayoutController),
    OrderPayoutReleaseController: Object.assign(OrderPayoutReleaseController, OrderPayoutReleaseController),
    OrderPayoutRefundController: Object.assign(OrderPayoutRefundController, OrderPayoutRefundController),
    OrderPayoutManualPaymentController: Object.assign(OrderPayoutManualPaymentController, OrderPayoutManualPaymentController),
    OrderPayoutCheckController: Object.assign(OrderPayoutCheckController, OrderPayoutCheckController),
    OrderPayoutFailureController: Object.assign(OrderPayoutFailureController, OrderPayoutFailureController),
    OrderPayoutRefundOutcomeController: Object.assign(OrderPayoutRefundOutcomeController, OrderPayoutRefundOutcomeController),
    ResendBusinessInvitationController: Object.assign(ResendBusinessInvitationController, ResendBusinessInvitationController),
    BusinessInvitationController: Object.assign(BusinessInvitationController, BusinessInvitationController),
    BusinessOwnerController: Object.assign(BusinessOwnerController, BusinessOwnerController),
    BusinessApprovalController: Object.assign(BusinessApprovalController, BusinessApprovalController),
    BusinessChangeRequestController: Object.assign(BusinessChangeRequestController, BusinessChangeRequestController),
    BusinessRejectionController: Object.assign(BusinessRejectionController, BusinessRejectionController),
    SubscriptionPaymentController: Object.assign(SubscriptionPaymentController, SubscriptionPaymentController),
    SmsCreditTopUpController: Object.assign(SmsCreditTopUpController, SmsCreditTopUpController),
}

export default Admin