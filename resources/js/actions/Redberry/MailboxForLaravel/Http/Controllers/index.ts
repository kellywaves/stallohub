import MailboxController from './MailboxController'
import ClearMailboxController from './ClearMailboxController'
import DeleteMailboxMessageController from './DeleteMailboxMessageController'
import SendTestMailController from './SendTestMailController'
import SeenController from './SeenController'
import AttachmentController from './AttachmentController'

const Controllers = {
    MailboxController: Object.assign(MailboxController, MailboxController),
    ClearMailboxController: Object.assign(ClearMailboxController, ClearMailboxController),
    DeleteMailboxMessageController: Object.assign(DeleteMailboxMessageController, DeleteMailboxMessageController),
    SendTestMailController: Object.assign(SendTestMailController, SendTestMailController),
    SeenController: Object.assign(SeenController, SeenController),
    AttachmentController: Object.assign(AttachmentController, AttachmentController),
}

export default Controllers