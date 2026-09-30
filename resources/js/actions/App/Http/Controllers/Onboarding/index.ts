import BusinessApplicationController from './BusinessApplicationController'
import ApplicationDetailsController from './ApplicationDetailsController'
import ApplicationStoreController from './ApplicationStoreController'
import ApplicationProductController from './ApplicationProductController'
import ApplicationPaymentController from './ApplicationPaymentController'
import ApplicationSubmissionController from './ApplicationSubmissionController'

const Onboarding = {
    BusinessApplicationController: Object.assign(BusinessApplicationController, BusinessApplicationController),
    ApplicationDetailsController: Object.assign(ApplicationDetailsController, ApplicationDetailsController),
    ApplicationStoreController: Object.assign(ApplicationStoreController, ApplicationStoreController),
    ApplicationProductController: Object.assign(ApplicationProductController, ApplicationProductController),
    ApplicationPaymentController: Object.assign(ApplicationPaymentController, ApplicationPaymentController),
    ApplicationSubmissionController: Object.assign(ApplicationSubmissionController, ApplicationSubmissionController),
}

export default Onboarding