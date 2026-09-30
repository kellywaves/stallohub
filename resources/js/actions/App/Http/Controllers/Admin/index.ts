import BusinessOnboardingController from './BusinessOnboardingController'
import ResendBusinessInvitationController from './ResendBusinessInvitationController'
import BusinessInvitationController from './BusinessInvitationController'
import BusinessOwnerController from './BusinessOwnerController'

const Admin = {
    BusinessOnboardingController: Object.assign(BusinessOnboardingController, BusinessOnboardingController),
    ResendBusinessInvitationController: Object.assign(ResendBusinessInvitationController, ResendBusinessInvitationController),
    BusinessInvitationController: Object.assign(BusinessInvitationController, BusinessInvitationController),
    BusinessOwnerController: Object.assign(BusinessOwnerController, BusinessOwnerController),
}

export default Admin