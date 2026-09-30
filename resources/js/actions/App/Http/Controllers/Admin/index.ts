import BusinessOnboardingController from './BusinessOnboardingController'
import PaymentController from './PaymentController'
import PaymentEventController from './PaymentEventController'
import ResendBusinessInvitationController from './ResendBusinessInvitationController'
import BusinessInvitationController from './BusinessInvitationController'
import BusinessOwnerController from './BusinessOwnerController'

const Admin = {
    BusinessOnboardingController: Object.assign(BusinessOnboardingController, BusinessOnboardingController),
    PaymentController: Object.assign(PaymentController, PaymentController),
    PaymentEventController: Object.assign(PaymentEventController, PaymentEventController),
    ResendBusinessInvitationController: Object.assign(ResendBusinessInvitationController, ResendBusinessInvitationController),
    BusinessInvitationController: Object.assign(BusinessInvitationController, BusinessInvitationController),
    BusinessOwnerController: Object.assign(BusinessOwnerController, BusinessOwnerController),
}

export default Admin