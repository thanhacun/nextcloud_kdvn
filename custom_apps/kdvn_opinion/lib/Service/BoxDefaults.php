<?php

declare(strict_types=1);

namespace OCA\KdvnOpinion\Service;

/**
 * The two boxes created (switched OFF, no reader group) when the app is installed, so nobody retypes the wording.
 * Texts follow docs/union-opinion-box/design.md. The Union president and HR/legal must still approve the Vietnamese
 * consent text before the box is switched on.
 */
class BoxDefaults {
	/** @return list<array<string, mixed>> */
	public static function all(): array {
		return [
			[
				'slug' => 'cong-doan',
				'name' => 'Hòm thư góp ý Công đoàn',
				'lang' => 'vi',
				'theme' => 'union',
				'intro' => 'BCH Công đoàn luôn sẵn sàng lắng nghe mọi ý kiến, kiến nghị và đề xuất sáng kiến của Bạn nhằm xây dựng môi trường làm việc tuân thủ pháp luật, chuyên nghiệp và thân thiện.',
				'consent' => "Ý kiến của bạn chỉ được Chủ tịch/BCH Công đoàn đọc, nhằm tổng hợp và đề xuất cải tiến môi trường làm việc.\nÝ kiến không được dùng để đánh giá hay xử lý cá nhân người góp ý.\nVui lòng không nhập thông tin mật của Công ty hoặc thông tin cá nhân của người khác.",
				'thanks' => 'Ý kiến của Bạn đã được gửi đến BCH Công đoàn. Trân trọng cảm ơn sự đồng hành và những đóng góp quý báu của Bạn!',
				'anonAllowed' => true,
				'anonText' => 'Hệ thống không lưu tên, tài khoản hay giờ gửi của bạn. Công đoàn không biết ai gửi và không thể phản hồi riêng cho bạn.',
				'pubText' => 'Họ tên của bạn được lưu cùng ý kiến và chỉ người được Công đoàn phân quyền xem được.',
				'pubTick' => 'Tôi đồng ý để Công đoàn lưu họ tên và nội dung ý kiến của tôi để xử lý góp ý này.',
				'topics' => [
					'Tâm tư, nguyện vọng',
					'Môi trường làm việc',
					'Công việc và quy trình làm việc',
					'Chính sách, chế độ và phúc lợi',
					'Quan hệ và phối hợp trong công việc',
					'Vấn đề cần Công đoàn hỗ trợ',
					'Đề xuất, sáng kiến cải tiến',
				],
				'allowOther' => true,
			],
			[
				'slug' => 'gd-opinion',
				'name' => 'Opinion Box',
				'lang' => 'en',
				'theme' => 'plain',
				'intro' => 'Share your opinion directly with the General Director. It is not sent by email: it is stored in this app, and only the General Director can open it.',
				'consent' => "Your opinion is used to understand and improve our workplace.\nIt is not used to evaluate or take action against the person who wrote it.\nPlease do not include confidential company information or personal details of other people.",
				'thanks' => 'Your opinion has been sent to the General Director. Thank you.',
				'anonAllowed' => true,
				'anonText' => 'Your name, account and the time of day are not saved. The General Director will not know who wrote it and cannot reply to you personally.',
				'pubText' => 'Your name is saved with your opinion and shown to the General Director only.',
				'pubTick' => '',
				'topics' => [],
				'allowOther' => false,
			],
		];
	}
}
