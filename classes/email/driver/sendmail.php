<?php
/**
 * Fuel is a fast, lightweight, community driven PHP 5.4+ framework.
 *
 * @package    Fuel
 * @version    1.9-dev
 * @author     Fuel Development Team
 * @license    MIT License
 * @copyright  2010-2026 Fuel Development Team
 * @link       https://fuelphp.com
 */

namespace Email;

class SendmailConnectionException extends \FuelException {}

class SendmailFailedException extends \EmailSendingFailedException {}

class Email_Driver_Sendmail extends \Email_Driver
{
	/**
	 * Initalted all needed for Sendmail mailing.
	 *
	 * @throws \SendmailConnectionException Could not open a sendmail connection
	 * @throws \SendmailFailedException     Failed sending email through sendmail
	 *
	 * @return  bool    Success boolean
	 */
	protected function _send()
	{
		// Build the message
		$message = $this->build_message();

		// Open a connection
		$return_path = $this->shell_envelope_sender();
		$handle = @popen($this->config['sendmail_path'] . " -oi -f ".$return_path." -t", 'w');

		// No connection?
		if(! is_resource($handle))
		{
			throw new \SendmailConnectionException('Could not open a sendmail connection at: '.$this->config['sendmail_path']);
		}

		try
		{
			static::write_transport($handle, $message['header']);
			static::write_transport($handle, $message['body']);
		}
		finally
		{
			$status = pclose($handle);
		}

		if ($status !== 0)
		{
			throw new \SendmailFailedException('Failed sending email through sendmail.');
		}

		return true;
	}

}
